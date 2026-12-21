<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

#[Signature('sso:link-user {user_id} {external_id}')]
#[Description('Link a local user to a verified Project A account ID')]
class LinkSsoUser extends Command
{
    public function handle(): int
    {
        $userId = $this->argument('user_id');
        $externalId = $this->argument('external_id');

        if (is_int($userId) && $userId > 0) {
            $userId = (string) $userId;
        }

        if (! is_string($userId) || ! ctype_digit($userId) || (int) $userId < 1) {
            $this->error('ID User lokal tidak valid.');

            return self::FAILURE;
        }

        if (! is_string($externalId) || preg_match('/^[1-9][0-9]*$/D', $externalId) !== 1) {
            $this->error('ID eksternal Project A harus berupa bilangan bulat positif.');

            return self::FAILURE;
        }

        if (mb_strlen($externalId) > 64) {
            $this->error('ID eksternal Project A tidak boleh lebih dari 64 karakter.');

            return self::FAILURE;
        }

        try {
            $result = DB::transaction(function () use ($userId, $externalId): string {
                $user = User::query()
                    ->with('petugas')
                    ->lockForUpdate()
                    ->find((int) $userId);

                if (! $user) {
                    return 'not_found';
                }

                if (! in_array($user->role, ['admin', 'petugas'], true)) {
                    return 'invalid_role';
                }

                if ($user->role === 'petugas' && (! $user->petugas || $user->petugas->peranList() === [])) {
                    return 'missing_petugas';
                }

                if ($user->sso_external_id !== null && $user->sso_external_id !== $externalId) {
                    return 'already_linked';
                }

                $externalIdInUse = User::query()
                    ->where('sso_external_id', $externalId)
                    ->where($user->getKeyName(), '!=', $user->getKey())
                    ->exists();

                if ($externalIdInUse) {
                    return 'external_id_in_use';
                }

                $user->forceFill(['sso_external_id' => $externalId])->save();

                return 'linked';
            });
        } catch (QueryException) {
            $this->error('ID Project A tersebut sudah terhubung ke akun lokal lain.');

            return self::FAILURE;
        }

        $messages = [
            'not_found' => 'User lokal tidak ditemukan.',
            'invalid_role' => 'Hanya User lokal ber-role admin atau petugas yang dapat ditautkan.',
            'missing_petugas' => 'User petugas belum memiliki data Petugas lokal dengan peran yang valid.',
            'already_linked' => 'User lokal sudah ditautkan ke ID Project A yang berbeda.',
            'external_id_in_use' => 'ID Project A tersebut sudah terhubung ke akun lokal lain.',
        ];

        if (isset($messages[$result])) {
            $this->error($messages[$result]);

            return self::FAILURE;
        }

        $this->info('Akun berhasil ditautkan menggunakan ID eksternal Project A.');

        return self::SUCCESS;
    }
}
