import '../../../../core/presentation/ui.dart';
import '../../../pets/presentation/widgets/pet_sheet.dart';
import '../../application/care_api.dart';
import '../../domain/care.dart';
import '../widgets/record_form.dart';
import '../widgets/record_view.dart';

/// A new record of the owner. It can come from a due date or from a visit, with their details already in.
class NewRecordPage extends StatelessWidget {
  const NewRecordPage(this.id, {super.key, required this.ask});

  final String id;
  final String? Function(String name) ask;

  @override
  Widget build(BuildContext context) {
    final care = CareApi(Door.owner, id);
    final visit = ask('visit');
    Widget form(String species, List<Doctor> doctors, RecordStart start) =>
        RecordForm(care, speciesId: species, start: start, doctors: doctors, onSaved: () => context.leave(PetSheet.home(id, 'records')));
    return PetSheet(
      id,
      tab: 'records',
      title: context.t('record.new'),
      beside: [care.doctors, if (visit != null) care.appointment(visit)],
      children: (context, pet) => [
        Load(
          care.doctors,
          builder: (context, doctors, _) => visit == null
              ? form(pet.species.id, doctors, (kind: ask('kind'), title: ask('title'), protocolId: ask('protocol'), visitId: null))
              : Load(
                  care.appointment(visit),
                  builder: (context, booked, _) => form(pet.species.id, doctors, (kind: booked.kind, title: booked.title, protocolId: null, visitId: visit)),
                ),
        ),
      ],
    );
  }
}

class RecordPage extends StatelessWidget {
  const RecordPage(this.id, this.record, {super.key});

  final String id;
  final String record;

  @override
  Widget build(BuildContext context) => LoadPage(
    CareApi(Door.owner, id).record(record),
    builder: (context, one) => UiSheet(
      icon: one.icon,
      back: PetSheet.home(id, 'records'),
      title: one.title,
      sub: context.t('record.kinds.${one.kind}'),
      children: [
        RecordView(one),
        if (!one.sealed && one.deletedAt == null) UiButton(context.t('common.edit'), icon: 'pencil', wide: true, to: '/app/pets/$id/records/${one.id}/edit'),
      ],
    ),
  );
}

class EditRecordPage extends StatelessWidget {
  const EditRecordPage(this.id, this.record, {super.key});

  final String id;
  final String record;

  @override
  Widget build(BuildContext context) {
    final care = CareApi(Door.owner, id);
    final back = '/app/pets/$id/records/$record';
    return PetSheet(
      id,
      back: back,
      title: context.t('record.edit'),
      beside: [care.doctors, care.record(record)],
      children: (context, pet) => [
        Load(
          care.record(record),
          fresh: true,
          builder: (context, one, _) => Load(
            care.doctors,
            builder: (context, doctors, _) => RecordForm(care, speciesId: pet.species.id, record: one, doctors: doctors, onSaved: () => context.leave(back)),
          ),
        ),
      ],
    );
  }
}
