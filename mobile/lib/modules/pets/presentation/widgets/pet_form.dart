import '../../../../core/presentation/ui.dart';
import '../../application/pets_api.dart';
import '../../domain/pet.dart';
import 'pet_sheet.dart';

/// Adding a pet and editing one: the same three short steps.
class PetForm extends StatelessWidget {
  const PetForm({super.key, this.pet, this.organizationId});

  final Pet? pet;

  /// The organization that will keep the new pet.
  final String? organizationId;

  Json _initial(Address? home) => {
    'name': pet?.name ?? '',
    'species_id': pet?.species.id,
    'breed_id': pet?.breedId,
    'photo_id': pet?.photo?.id,
    'gender': pet?.gender,
    'birth_date': pet?.birthDate ?? '',
    'is_birth_estimated': pet?.isBirthEstimated ?? false,
    'color': pet?.color ?? '',
    'coat_type': pet?.coat ?? '',
    'weight_kg': pet?.weight,
    'microchip_number': pet?.microchip ?? '',
    'passport_number': pet?.passport ?? '',
    'blood_type': pet?.blood ?? '',
    'is_neutered': pet?.isNeutered,
    'distinctive_marks': pet?.marks ?? '',
    ...Address.fields(pet?.address ?? home),
    'temperament': pet?.temperament ?? '',
    'allergies': pet?.allergies ?? '',
    'chronic_conditions': pet?.chronic ?? '',
    'dietary_notes': pet?.diet ?? '',
    'emergency_instructions': pet?.emergency ?? '',
    'seeks_mate': pet?.seeksMate ?? false,
    'is_public': pet?.isPublic ?? true,
  };

  /// A pet has an area. The street stays with its owner.
  Json _shape(Json values) => {...values, if (pet == null) 'organization_id': ?organizationId}
    ..remove('address')
    ..remove('location');

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final one = pet;
    return UiPanel(
      children: [
        UiForm(
          to: (_) => one == null ? PetsApi.create : PetsApi.one(one.id),
          verb: one == null ? Verb.post : Verb.patch,
          initial: _initial(context.kernel.session.me?.address),
          required: const {'name', 'species_id'},
          shape: _shape,
          watch: const {'species_id'},
          ask: (form) => Question(
            t(one == null ? 'owner.form.add_ask' : 'owner.form.edit_ask', {'name': form.text('name')}),
            yes: t(one == null ? 'common.yes_add' : 'common.yes_save'),
            icon: 'paw-print',
          ),
          send: t('common.save'),
          sendIcon: 'check',
          onSaved: (envelope, _) => context.leave(PetSheet.home(Pet(envelope['data'] as Json).id)),
          steps: [
            FormStep(label: t('owner.form.who'), icon: 'paw-print', names: const {'name', 'species_id', 'breed_id', 'photo_id'}, fields: (form) => _who(context, form)),
            FormStep(
              label: t('owner.form.identity'),
              icon: 'id-card',
              names: const {'gender', 'birth_date', 'color', 'coat_type', 'weight_kg', 'microchip_number', 'passport_number', 'blood_type', 'distinctive_marks'},
              fields: (_) => _identity(context),
            ),
            FormStep(label: t('owner.form.care'), icon: 'hand-heart', names: const {}, fields: (form) => _care(context, form)),
          ],
        ),
      ],
    );
  }

  List<Widget> _who(BuildContext context, FormController form) {
    final t = context.t;
    return [
      UiPhoto(name: 'photo_id', collection: 'pet', current: pet?.photo, label: t('owner.form.photo')),
      UiText(name: 'name', icon: 'paw-print', length: 40, label: t('owner.form.name'), placeholder: t('owner.form.name_hint')),
      FutureBuilder(
        future: context.kernel.options('species'),
        builder: (context, answer) => UiChoice(
          name: 'species_id',
          label: t('filters.species'),
          choices: [for (final one in answer.data ?? const <Option>[]) (value: one.value, label: one.label, icon: one.icon ?? 'paw-print', media: null)],
          onChanged: (_) => form.change('breed_id', null),
        ),
      ),
      UiSelect(
        name: 'breed_id',
        list: 'breeds',
        icon: 'dna',
        parent: form.text('species_id'),
        needsParent: true,
        label: t('filters.breed'),
        placeholder: form.text('species_id') == null ? t('owner.form.species_first') : null,
      ),
    ];
  }

  List<Widget> _identity(BuildContext context) {
    final t = context.t;
    final verified = pet?.isAgeVerified ?? false;
    return [
      UiChoice(name: 'gender', small: true, columns: 2, label: t('pet.gender'), choices: choicesOf(Looks.genders, (key) => t('pet.$key'))),
      if (verified)
        UiText(icon: 'lock', locked: true, label: t('owner.form.birth'), value: context.show.date(pet!.birthDate), hint: t('owner.form.birth_locked'))
      else ...[
        UiDate(name: 'birth_date', icon: 'cake', max: Calendar.day(), label: t('owner.form.birth')),
        UiToggle(name: 'is_birth_estimated', icon: 'cake', label: t('owner.form.estimated')),
      ],
      UiText(name: 'weight_kg', kind: TextKind.decimal, icon: 'weight', label: t('record.weight')),
      UiText(name: 'microchip_number', kind: TextKind.whole, icon: 'scan-line', length: 15, label: t('owner.form.chip'), hint: t('owner.form.chip_hint')),
      UiText(name: 'passport_number', kind: TextKind.code, icon: 'book-open', length: 40, label: t('owner.form.passport')),
      UiText(name: 'blood_type', icon: 'droplet', length: 20, label: t('owner.form.blood')),
      UiText(name: 'color', icon: 'palette', length: 60, label: t('pet.color')),
      UiText(name: 'coat_type', icon: 'feather', length: 60, label: t('pet.coat')),
      UiText(name: 'distinctive_marks', icon: 'fingerprint-pattern', length: 300, label: t('pet.marks')),
      UiToggle(name: 'is_neutered', icon: 'scissors', label: t('pet.neutered')),
    ];
  }

  List<Widget> _care(BuildContext context, FormController form) {
    final t = context.t;
    return [
      const UiPlace(street: false),
      UiText(name: 'allergies', icon: 'wheat-off', length: 500, label: t('pet.allergies')),
      UiText(name: 'chronic_conditions', icon: 'activity', length: 500, label: t('pet.chronic')),
      UiText(name: 'dietary_notes', icon: 'bone', length: 500, label: t('pet.food')),
      UiText(name: 'temperament', icon: 'smile', length: 300, label: t('pet.temperament')),
      UiText(name: 'emergency_instructions', icon: 'shield-alert', length: 500, label: t('owner.form.emergency'), hint: t('owner.form.emergency_hint')),
      if (form['is_neutered'] != true) UiToggle(name: 'seeks_mate', icon: 'heart', label: t('owner.form.seeks_mate'), hint: t('owner.form.seeks_mate_hint')),
      UiToggle(name: 'is_public', icon: 'globe', label: t('owner.form.public'), hint: t('owner.form.public_hint')),
    ];
  }
}
