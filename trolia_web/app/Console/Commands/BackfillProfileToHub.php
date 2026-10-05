<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\HubAuthService;
use Illuminate\Console\Command;

class BackfillProfileToHub extends Command
{
    protected $signature = 'trolia:backfill-profile-to-hub {--dry-run}';

    protected $description = 'Backfill data profil user lama ke hub-auth-api.';

    public function handle(HubAuthService $hubAuthService): int
    {
        $users = User::whereNotNull('uuid')->get();
        $totalUsers = $users->count();
        $dryRun = (bool) $this->option('dry-run');
        $successCount = 0;
        $failures = [];

        foreach ($users as $index => $user) {
            $this->line(sprintf('[%d/%d] Memproses %s...', $index + 1, $totalUsers, $user->email));

            $fields = [];
            if ($user->name !== null && trim((string) $user->name) !== '') {
                $fields['name'] = $user->name;
            }
            if ($user->tanggal_lahir !== null && trim((string) $user->tanggal_lahir) !== '') {
                $fields['tanggal_lahir'] = $user->tanggal_lahir->format('Y-m-d');
            }
            if ($user->jenis_kelamin !== null && trim((string) $user->jenis_kelamin) !== '') {
                $fields['jenis_kelamin'] = $user->jenis_kelamin;
            }
            if ($user->status_pernikahan !== null && trim((string) $user->status_pernikahan) !== '') {
                $fields['status_pernikahan'] = $user->status_pernikahan;
            }
            $fields['only_if_empty'] = true;

            $photoPath = $user->foto_profil;
            $hasLocalPhoto = !empty($photoPath)
                && !str_starts_with($photoPath, 'http://')
                && !str_starts_with($photoPath, 'https://');

            if ($dryRun) {
                $this->line('  Field profil yang akan dikirim: ' . var_export($fields, true));
                if ($hasLocalPhoto) {
                    $this->line('  Foto lokal akan dicoba di-backfill: ' . $photoPath);
                } else {
                    $this->line('  Foto dilewati (kosong atau sudah URL hub)');
                }

                continue;
            }

            $userErrors = [];
            $profileResult = $hubAuthService->updateProfile($user->uuid, $fields);
            $profileSuccess = ($profileResult['success'] ?? false) === true;
            $profileMessage = $profileResult['message'] ?? ($profileSuccess ? 'Profil berhasil diperbarui' : 'Gagal memperbarui profil');
            $this->line('  Profil: ' . ($profileSuccess ? 'Sukses' : 'Gagal') . ' - ' . $profileMessage);
            if (!$profileSuccess) {
                $userErrors[] = 'Profil: ' . $profileMessage;
            }

            if ($hasLocalPhoto) {
                $avatarResult = $hubAuthService->updateAvatarFromPath(
                    $user->uuid,
                    $photoPath,
                    basename($photoPath),
                    true
                );
                $avatarSuccess = ($avatarResult['success'] ?? false) === true;
                $avatarMessage = $avatarResult['message'] ?? ($avatarSuccess ? 'Foto profil berhasil diperbarui' : 'Gagal memperbarui foto profil');
                $this->line('  Foto: ' . ($avatarSuccess ? 'Sukses' : 'Gagal') . ' - ' . $avatarMessage);
                if (!$avatarSuccess) {
                    $userErrors[] = 'Foto: ' . $avatarMessage;
                }
            } else {
                $this->line('  Foto dilewati (kosong atau sudah URL hub)');
            }

            if ($userErrors === []) {
                $successCount++;
            } else {
                $failures[] = [
                    'email' => $user->email ?: '(tanpa email)',
                    'message' => implode('; ', $userErrors),
                ];
            }

            if ($index < $totalUsers - 1) {
                usleep(300000);
            }
        }

        $this->newLine();
        $this->info('Ringkasan backfill:');
        $this->line('Total user diproses: ' . $totalUsers);
        $this->line('Sukses: ' . $successCount);
        $this->line('Gagal: ' . count($failures));

        if ($dryRun) {
            $this->comment('Dry-run aktif: tidak ada request ke hub yang dilakukan.');
        }

        foreach ($failures as $failure) {
            $this->error($failure['email'] . ': ' . $failure['message']);
        }

        return $failures === [] ? self::SUCCESS : self::FAILURE;
    }
}