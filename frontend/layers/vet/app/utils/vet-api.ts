import type { VetDashboard, VetPetFile } from '#layers/core/shared/types/pets'

/** What a verified vet does with a pet whose owner opened the file. */
export const vetApi = {
  dashboard: endpoint<VetDashboard>('vet/dashboard'),
  open: endpoint<{ pet_id: string, expires_at: string }>('vet/access-pet'),
  pet: (id: string) => endpoint<VetPetFile>(`vet/pets/${id}`),
  confirmAge: (id: string) => endpoint<null>(`vet/pets/${id}/verify-age`),
}
