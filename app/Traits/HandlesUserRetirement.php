<?php

namespace App\Traits;

use Illuminate\Support\Str;

trait HandlesUserRetirement
{
    protected function processUserRemoval(object $user, $userRepository, $userQualificationRepository): void
    {
        $teamIds = array_filter($user->qualification->getTeamIds(), static fn(int $id) => $id !== $user->id);

        $userRepository->updateWhere(
            ['parent_ssid' => $user->ssid],
            ['parent_ssid' => $user->parent_ssid]
        );

        if (empty($teamIds)) {
            $this->anonymizeAndDeleteUser($user, $userRepository);
            return;
        }

        $pos = $user->qualification->pos;
        $userQualificationRepository->updatePosAfterRemoved($pos, $user->id);

        $this->anonymizeAndDeleteUser($user, $userRepository);
    }

    protected function anonymizeAndDeleteUser(object $user, $userRepository): void
    {
        do {
            $random = Str::random(10);

            $newEmail = 'retired_' . $random . '_' . preg_replace('/[^a-zA-Z0-9@.]/', '', $user->email);
            $newPhone = 'retired_' . $random . '_' . preg_replace('/[^0-9]/', '', $user->phone_number);
            $newDocNumber = 'retired_' . $random . '_' . preg_replace('/[^a-zA-Z0-9]/', '', $user->settings->document_number);
        } while (
            $userRepository->valueExists('email', $newEmail) ||
            $userRepository->valueExists('phone_number', $newPhone) ||
            $userRepository->valueExistsWithRelation('document_number', $newDocNumber, 'settings')
        );

        $user->email = $newEmail;
        $user->phone_number = $newPhone;
        $user->save();

        $user->settings->document_number = $newDocNumber;
        $user->settings->save();

        $user->delete();
    }
}
