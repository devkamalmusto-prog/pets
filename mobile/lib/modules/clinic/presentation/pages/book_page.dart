import '../../../../core/presentation/ui.dart';
import '../../../pets/application/pets_api.dart';
import '../../../pets/domain/pet.dart';
import '../../../pets/presentation/widgets/pet_choices.dart';
import '../../application/clinic_api.dart';
import '../../domain/clinic.dart';
import '../widgets/booking_row.dart';
import '../widgets/booking_times.dart';

/// Books a visit at a clinic or with a vet: what for, when, and who comes.
class BookPage extends StatelessWidget {
  const BookPage(this.type, this.slug, {super.key, this.pet});

  final String type;
  final String slug;
  final String? pet;

  String get _back => '/${type == 'vets' ? 'vets' : 'directory'}/$slug';

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return LoadPage(
      BookingApi.place(type, slug),
      beside: [PetsApi.mine],
      builder: (context, place) => place == null
          ? UiPage(
              children: [
                UiEmpty(
                  icon: 'calendar-days',
                  title: t('booking.closed'),
                  body: t('booking.closed_body'),
                  actions: [UiButton(t('common.back'), icon: 'arrow-left', tone: ButtonTone.soft, to: _back)],
                ),
              ],
            )
          : UiSheet(
              title: place.name,
              sub: context.show.area(place.address).isEmpty ? t('booking.book') : context.show.area(place.address),
              icon: place.icon,
              back: _back,
              children: [
                if (place.note != null) UiNotice(icon: 'megaphone', title: place.note!, tone: Tone.amber),
                Load(
                  PetsApi.mine,
                  query: const {'per_page': 50},
                  builder: (context, pets, _) => _Form(place, pets: pets, pet: pet ?? (pets.length == 1 ? pets.first.id : null)),
                ),
              ],
            ),
    );
  }
}

class _Form extends StatelessWidget {
  const _Form(this.place, {required this.pets, this.pet});

  final OpenPractice place;
  final List<PetSummary> pets;
  final String? pet;

  String _price(BuildContext context, Offer offer) =>
      context.show.dots([context.t('booking.minutes', const {}, offer.minutes), if (offer.price != null) context.show.syp(offer.price!)]);

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final offers = place.offers;
    return UiForm(
      to: (_) => BookingApi.book,
      initial: {'practice_id': place.id, 'offer_id': null, 'vet_profile_id': null, 'starts_at': null, 'pet_id': pet, 'shares_file': true, 'notes': ''},
      required: {if (offers.isNotEmpty) 'offer_id', 'starts_at', 'pet_id'},
      watch: const {'offer_id', 'vet_profile_id', 'starts_at'},
      ask: (form) => Question(t('booking.ask', {'name': place.name}), body: whenOf(context, form.text('starts_at')!), yes: t('booking.yes'), icon: 'calendar-check'),
      send: t('booking.send'),
      sendIcon: 'calendar-check',
      onSaved: (envelope, _) => context.leave('/app/bookings/${envelope.need('data', Booking.new).id}'),
      steps: [
        FormStep(
          label: t('booking.step.what'),
          icon: 'list-checks',
          names: {if (offers.isNotEmpty) 'offer_id'},
          fields: (form) => [
            for (final offer in offers)
              UiTap(
                onTap: () => form.change('offer_id', offer.id),
                selected: form['offer_id'] == offer.id,
                border: true,
                borderColor: form['offer_id'] == offer.id ? Shade.brand : null,
                color: form['offer_id'] == offer.id ? Shade.well : null,
                child: Padding(
                  padding: const EdgeInsets.all(12),
                  child: UiRow(
                    icon: offer.icon,
                    title: offer.name,
                    sub: _price(context, offer),
                    trailing: form['offer_id'] == offer.id ? UiIcon('circle-check', size: 28, color: Shade.brand) : null,
                  ),
                ),
              ),
            if (place.doctors.length > 1)
              UiChoice(
                name: 'vet_profile_id',
                label: t('booking.any_doctor'),
                choices: [for (final one in place.doctors) (value: one.id, label: one.person.name, icon: 'stethoscope', media: one.person.avatar)],
              ),
          ],
        ),
        FormStep(
          label: t('booking.step.when'),
          icon: 'calendar-clock',
          names: const {'starts_at'},
          fields: (form) => [
            BookingTimes(
              practice: place.id,
              offer: form.text('offer_id'),
              doctor: form.text('vet_profile_id'),
              daysAhead: place.daysAhead,
              value: form.text('starts_at'),
              onChanged: (time) => form.change('starts_at', time),
            ),
          ],
        ),
        FormStep(
          label: t('booking.step.who'),
          icon: 'paw-print',
          names: const {'pet_id'},
          fields: (form) => [
            if (pets.isEmpty)
              UiEmpty(
                icon: 'paw-print',
                title: t('booking.no_pets'),
                actions: [UiButton(t('nav.add'), icon: 'plus', to: '/app/pets/new')],
              )
            else
              UiChoice(name: 'pet_id', label: t('booking.which_pet'), choices: petChoices(pets)),
            UiToggle(name: 'shares_file', icon: 'folder-open', label: t('booking.share'), hint: t('booking.share_hint')),
            UiText(name: 'notes', rows: 3, length: 500, label: t('booking.notes'), placeholder: t('booking.notes_hint')),
          ],
        ),
      ],
    );
  }
}
