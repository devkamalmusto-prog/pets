import 'package:flutter/widgets.dart';

import '../../application/endpoint.dart';
import '../../application/form_controller.dart';
import '../../application/ports.dart';
import '../../domain/json.dart';
import '../context.dart';
import '../kit/ui_button.dart';
import '../kit/ui_page.dart';

/// One part of a longer form, on a screen of its own.
class FormStep {
  const FormStep({required this.label, required this.icon, required this.names, required this.fields});

  final String label;
  final String icon;

  /// The fields that must be right before the next step opens.
  final Set<String> names;
  final List<Widget> Function(FormController form) fields;
}

/// A form of the app. It keeps the values, checks each one while it is written, asks before it sends and says what happened.
/// Inputs inside need only a name.
class UiForm extends StatefulWidget {
  const UiForm({
    super.key,
    required this.to,
    required this.initial,
    required this.onSaved,
    this.builder,
    this.steps,
    this.required = const {},
    this.verb = Verb.post,
    this.shape,
    this.watch = const {},
    this.accepts,
    this.ask,
    this.onRefused,
    this.send,
    this.sendIcon,
    this.tone = ButtonTone.brand,
    this.quiet = false,
  }) : assert((builder == null) != (steps == null), 'A form has fields or steps.');

  final Endpoint<Object?> Function(FormController? form) to;
  final Json initial;
  final Set<String> required;
  final Verb verb;
  final Json Function(Json values)? shape;

  /// Fields that change what the form shows.
  final Set<String> watch;
  final List<Widget> Function(BuildContext context, FormController form)? builder;
  final List<FormStep>? steps;

  /// What the whole form needs besides its required fields.
  final bool Function(FormController form)? accepts;

  /// Hears why it was not saved, when there is another way forward.
  final void Function(FormController form)? onRefused;

  /// The question before sending. Without one it is sent at once.
  final Question Function(FormController form)? ask;
  final void Function(Json envelope, FormController form) onSaved;

  /// The words of the button.
  final String? send;
  final String? sendIcon;
  final ButtonTone tone;

  /// Says nothing after success, because the next screen does.
  final bool quiet;

  @override
  State<UiForm> createState() => UiFormState();
}

class UiFormState extends State<UiForm> {
  late final FormController form = FormController(
    gateway: context.kernel.gateway,
    to: () => widget.to(_ready ? form : null),
    initial: widget.initial,
    required: widget.required,
    verb: widget.verb,
    shape: widget.shape,
  );
  bool _ready = false;
  int _step = 0;

  @override
  void initState() {
    super.initState();
    form;
    _ready = true;
    for (final name in widget.watch) {
      form.cell(name).addListener(_changed);
    }
  }

  void _changed() {
    if (mounted) setState(() {});
  }

  @override
  void dispose() {
    form.dispose();
    super.dispose();
  }

  bool get ready => form.ready && (widget.accepts?.call(form) ?? true);

  Future<void> submit() async {
    if (!ready || form.busy) return;
    FocusManager.instance.primaryFocus?.unfocus();
    final kernel = context.kernel;
    form.refusal = null;
    Json? envelope;
    Future<void> run() async {
      try {
        envelope = await form.send();
        kernel.answers.age();
        if (!widget.quiet) kernel.voice.say(envelope!.maybe('message'));
      } catch (error) {
        kernel.explain(error);
      }
    }

    final question = widget.ask?.call(form);
    await (question == null ? run() : kernel.voice.ask(question, run));
    if (!mounted) return;
    if (envelope != null) return widget.onSaved(envelope!, form);
    if (form.refusal != null) widget.onRefused?.call(form);
  }

  void _move(int by) {
    FocusManager.instance.primaryFocus?.unfocus();
    setState(() => _step += by);
    Scrollable.maybeOf(context)?.position.jumpTo(0);
  }

  @override
  Widget build(BuildContext context) => FormScope(
    state: this,
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 14,
      children: widget.steps == null
          ? [...widget.builder!(context, form), if (widget.send != null) UiSubmit(widget.send!, icon: widget.sendIcon, tone: widget.tone)]
          : _stepFields(context, widget.steps!),
    ),
  );

  List<Widget> _stepFields(BuildContext context, List<FormStep> steps) {
    final now = steps[_step];
    final last = _step == steps.length - 1;
    return [
      UiSteps(steps: [for (final step in steps) (label: step.label, icon: step.icon)], at: _step),
      ...now.fields(form),
      ListenableBuilder(
        listenable: form,
        builder: (context, _) => Row(
          spacing: 10,
          children: [
            if (_step > 0)
              Expanded(
                child: UiButton(context.t('common.back'), size: ButtonSize.lg, wide: true, tone: ButtonTone.line, onTap: () => _move(-1)),
              ),
            Expanded(
              flex: 2,
              child: last
                  ? UiSubmit(widget.send ?? context.t('common.save'), icon: widget.sendIcon, tone: widget.tone)
                  : UiButton(context.t('common.next'), size: ButtonSize.lg, wide: true, icon: 'arrow-right', enabled: form.stepReady(now.names), onTap: () => _move(1)),
            ),
          ],
        ),
      ),
    ];
  }
}

/// Hands the form to every input inside it.
class FormScope extends InheritedWidget {
  const FormScope({super.key, required this.state, required super.child});

  final UiFormState state;

  static UiFormState? maybeOf(BuildContext context) => context.dependOnInheritedWidgetOfExactType<FormScope>()?.state;

  @override
  bool updateShouldNotify(FormScope old) => old.state != state;
}

/// The button that ends a form. It opens when every needed field is filled and none is wrong.
class UiSubmit extends StatelessWidget {
  const UiSubmit(this.text, {super.key, this.icon, this.tone = ButtonTone.brand});

  final String text;
  final String? icon;
  final ButtonTone tone;

  @override
  Widget build(BuildContext context) {
    final state = FormScope.maybeOf(context)!;
    return ListenableBuilder(
      listenable: state.form,
      builder: (_, _) => UiButton(text, icon: icon, tone: tone, size: ButtonSize.lg, wide: true, enabled: state.ready, busy: state.form.busy, onTap: state.submit),
    );
  }
}
