import '../../../../core/presentation/ui.dart';
import '../../../billing/presentation/widgets/pay_fields.dart';
import '../../../billing/presentation/widgets/prices.dart';
import '../../../pets/domain/pet.dart';
import '../../../pets/presentation/widgets/pet_sheet.dart';
import '../../application/tags_api.dart';
import '../../domain/tag.dart';
import '../widgets/order_track.dart';
import '../widgets/pet_tag.dart';
import '../widgets/qr_tag.dart';

/// Orders a printed tag for the collar.
class OrderPage extends StatelessWidget {
  const OrderPage(this.id, {super.key});

  final String id;

  @override
  Widget build(BuildContext context) => PetSheet(
    id,
    bare: true,
    back: '/app/pets/$id/qr',
    title: context.t('order.new'),
    sub: context.t('order.new_body'),
    beside: [TagsApi.products, TagsApi.designs(id)],
    children: (context, pet) => [
      Load(
        TagsApi.products,
        waiting: const UiSkeleton(tall: true),
        builder: (context, products, _) => products.isEmpty
            ? UiEmpty(icon: 'printer', title: context.t('order.no_products'))
            : Load(TagsApi.designs(id), waiting: const UiSkeleton(tall: true), builder: (context, designs, _) => _Order(pet, products, designs)),
      ),
    ],
  );
}

/// Three steps: what is printed, where it goes, how it is paid.
class _Order extends StatelessWidget {
  const _Order(this.pet, this.products, this.designs);

  final Pet pet;
  final List<PrintProduct> products;
  final List<QrDesign> designs;

  static const _place = {'receiver', 'phone', 'governorate_id', 'city_id', 'district', 'address', 'notes'};
  static const _height = 190.0;
  static const _most = 20;

  PrintProduct _product(FormController form) => products.firstWhere((one) => one.id == form.text('product_id'), orElse: () => products.first);

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final me = context.kernel.session.me;
    return UiPanel(
      children: [
        UiForm(
          to: (_) => TagsApi.order,
          initial: {
            'product_id': products.first.id,
            'design_id': designs.firstOrNull?.id,
            'quantity': 1,
            'receiver': me?.name ?? '',
            'phone': me?.phone ?? '',
            ...Address.fields(me?.address)..remove('location'),
            'notes': '',
            ...PayFields.blank,
          },
          required: const {'product_id', 'quantity', 'receiver', 'phone', 'governorate_id', 'address', 'method_id'},
          shape: (values) => {...values, 'pet_id': pet.id},
          watch: const {'product_id', 'design_id', 'quantity'},
          ask: (form) => Question(t('order.ask', {'product': _product(form).name, 'name': pet.name}), body: t('pay.ask_body'), yes: t('order.yes'), icon: 'printer'),
          send: t('order.send'),
          sendIcon: 'printer',
          onSaved: (_, _) => context.leave('/app/orders'),
          steps: [
            FormStep(label: t('order.step_product'), icon: 'printer', names: const {'product_id', 'design_id', 'quantity'}, fields: (form) => _what(context, form)),
            FormStep(
              label: t('order.step_place'),
              icon: 'truck',
              names: _place,
              fields: (_) => [
                UiText(name: 'receiver', icon: 'user', length: 80, autofill: const [AutofillHints.name], label: t('order.receiver')),
                UiText(name: 'phone', kind: TextKind.phone, icon: 'phone', autofill: const [AutofillHints.telephoneNumber], label: t('order.phone')),
                const UiPlace(),
                UiText(name: 'notes', icon: 'notebook-pen', length: 300, label: t('order.notes')),
              ],
            ),
            FormStep(
              label: t('order.step_pay'),
              icon: 'credit-card',
              names: const {},
              fields: (form) => [PayFields(_product(form).price, form, quantity: form['quantity'] as int? ?? 1)],
            ),
          ],
        ),
      ],
    );
  }

  List<Widget> _what(BuildContext context, FormController form) {
    final t = context.t;
    final product = _product(form);
    final look = designs.where((one) => one.id == form.text('design_id')).firstOrNull?.look ?? plainLook(context.kernel.platform);
    return [
      SizedBox(
        height: _height,
        child: Center(child: PetTag(pet, look.but({'shape': product.shape}))),
      ),
      Text(product.name, style: Letter.heading),
      if (product.summary != null) Text(product.summary!, style: Letter.note),
      PriceTag(product.price),
      UiChoice(name: 'product_id', columns: 2, label: t('order.product'), choices: [for (final one in products) (value: one.id, label: one.name, icon: one.icon, media: null)]),
      if (designs.isNotEmpty)
        TagOptions(
          [for (final one in designs) (value: one.id, label: one.name, look: one.look)],
          bare: true,
          pet: pet,
          label: t('order.design'),
          chosen: form.text('design_id'),
          onPick: (id) => form.change('design_id', id),
        ),
      UiCount(name: 'quantity', max: _most, label: t('order.quantity')),
    ];
  }
}

/// Everything the person ordered for a collar, and how far each has come.
class OrdersPage extends StatelessWidget {
  const OrdersPage({super.key});

  static const _side = 104.0;

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    return UiPage(
      children: [
        UiHead(t('nav.orders'), sub: t('order.sub'), icon: 'package'),
        Listing(
          TagsApi.orders,
          query: const {'per_page': 8},
          icon: 'printer',
          empty: t('order.none'),
          body: t('order.none_body'),
          emptyActions: [UiButton(t('order.start'), icon: 'qr-code', to: '/app')],
          waiting: const UiSkeleton(tall: true),
          builder: (context, orders) => cards(
            orders,
            (row) => UiPanel(
              children: [
                Row(
                  spacing: 14,
                  children: [
                    SizedBox.square(
                      dimension: _side,
                      child: Center(
                        child: QrTag(value: row.link, look: row.look, name: row.pet.name, icon: row.pet.species.icon, photo: row.pet.photo),
                      ),
                    ),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        spacing: 4,
                        children: [
                          Text('${row.product.name} × ${row.quantity}', style: Letter.strong),
                          Text(show.dots([row.pet.name, show.date(row.createdAt, short: true)]), style: Letter.note),
                          Text(t('order.to', {'name': row.receiver, 'area': show.area(row.address)}), style: Letter.note),
                          UiTag.look(t('order.status.${row.status}'), Looks.order[row.status]!),
                        ],
                      ),
                    ),
                  ],
                ),
                if (row.status != 'cancelled') OrderTrack(row.status),
                if (row.tracking != null) UiHint('${t('order.tracking')}: ${Format.ltr(row.tracking!)}', icon: 'truck'),
              ],
            ),
          ),
        ),
      ],
    );
  }
}
