import type { Appointment, Medicine } from '#layers/core/shared/types/schedule'
import type { MedicalRecord } from '#layers/core/shared/types/pets'

/** Who is writing: the owner from their pet's page, or the vet from the file they opened. */
export type Door = 'owner' | 'vet'

/** The care of one pet. Owner and vet do the same things through their own door. */
export function careApi(door: Door, petId: string) {
  const at = `${door}/pets/${petId}`
  const records = door === 'vet' ? 'medical-records' : 'records'

  return {
    records: endpoint<MedicalRecord[]>(`${at}/${records}`),
    addRecord: endpoint<MedicalRecord>(`${at}/${records}`),
    record: (id: string) => endpoint<MedicalRecord>(`${at}/${records}/${id}`),

    appointments: endpoint<Appointment[]>(`${at}/appointments`),
    book: endpoint<Appointment>(`${at}/appointments`),
    appointment: (id: string) => endpoint<Appointment>(`${at}/appointments/${id}`),
    closeAppointment: (id: string) => endpoint<Appointment>(`${at}/appointments/${id}/close`),

    medicines: endpoint<Medicine[]>(`${at}/medicines`),
    prescribe: endpoint<Medicine>(`${at}/medicines`),
    medicine: (id: string) => endpoint<Medicine>(`${at}/medicines/${id}`),
    stopMedicine: (id: string) => endpoint<Medicine>(`${at}/medicines/${id}/stop`),
    doses: (id: string) => endpoint<Medicine>(`${at}/medicines/${id}/doses`),
  }
}
