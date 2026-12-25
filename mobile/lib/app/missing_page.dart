import 'package:flutter/widgets.dart';

import '../core/presentation/context.dart';
import '../core/presentation/kit/ui_button.dart';
import '../core/presentation/kit/ui_page.dart';

const missingPath = '/missing';

/// An address that leads nowhere, or to a place that is not for this person.
class MissingPage extends StatelessWidget {
  const MissingPage({super.key});

  @override
  Widget build(BuildContext context) => UiPage(
    children: [
      UiEmpty(
        icon: 'search',
        title: context.t('errors.missing_title'),
        body: context.t('errors.missing_body'),
        actions: [UiButton(context.t('nav.home'), icon: 'house', to: '/')],
      ),
    ],
  );
}
