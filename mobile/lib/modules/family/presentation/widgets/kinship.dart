import '../../../../core/application/kernel.dart';
import '../../../../core/presentation/ui.dart';

/// The two pets share close ancestors: the owner decides, knowing who they are. Says whether they went on.
Future<bool> askKinship(Kernel kernel, FormController form, Endpoint<Object?> to) async {
  final refusal = form.refusal;
  if (refusal?.code != 'kinship') return false;
  final t = kernel.words.call;
  final done = await kernel.act(
    Verb.post,
    to,
    body: {...form.body, 'accept_kinship': true},
    ask: Question(
      t('family.kin_title'),
      body: t('family.kin_body', {'names': refusal!.meta.words('common').join(t('common.comma'))}),
      yes: t('family.kin_yes'),
      icon: 'triangle-alert',
      tone: Tone.amber,
    ),
  );
  return done != null;
}
