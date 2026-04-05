<?php

namespace App\Services;

use App\Repository\LanguageRepositoryInterface;
use App\Repository\NotificationTypeRepositoryInterface;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final readonly class NotificationTypeService
{
    public function __construct(
        private NotificationTypeRepositoryInterface $notificationTypeRepository,
        private LanguageRepositoryInterface $languageRepository
    ) {}

    public function getNotificationTypes(array $filters): object|false
    {
        try {
            $languageCode = $filters['language_code'];

            return $this->notificationTypeRepository->getNotificationTypes($languageCode);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getSingleNotificationType(int $notificationTypeId, array $filters): object|false
    {
        try {
            $languageCode = $filters['language_code'];

            return $this->notificationTypeRepository->getSingleNotificationType($notificationTypeId, $languageCode);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function update(array $data, int $notificationTypeId)
    {
        try {
            DB::beginTransaction();
            $notificationType = $this->notificationTypeRepository->find($notificationTypeId);
            $notificationType->update([
                'is_active' => $data['is_active'],
            ]);
            if (isset($data['translatable_info'])) {
                foreach ($data['translatable_info'] as $lang => $translation) {
                    $translation['language_id'] = $this->languageRepository->firstWhere(['locale' => $lang])->id;
                    $notificationType->translations()->where('language_id', $translation['language_id'])->updateOrCreate(
                        ['notification_type_id' => $notificationTypeId, 'language_id' => $translation['language_id']],
                        [
                            'language_id' => $translation['language_id'],
                            'notification_type_id' => $notificationTypeId,
                            'translation' => $translation['text'],
                        ]
                    );
                }
            }
            DB::commit();

            return $notificationType->refresh();
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }
}
