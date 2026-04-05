<?php

namespace App\Services;

use App\Helpers\Helpers;
use App\Repository\ContactDetailRepositoryInterface;
use App\Repository\ContactDetailTypeRepositoryInterface;
use App\Repository\LanguageRepositoryInterface;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final readonly class ContactDetailService
{
    public function __construct(
        private ContactDetailRepositoryInterface $contactDetailRepository,
        private ContactDetailTypeRepositoryInterface $contactDetailTypeRepository,
        private LanguageRepositoryInterface $languageRepository,
    ) {}

    public function store(array $validatedData): object|false
    {
        try {
            DB::beginTransaction();
            if (isset($validatedData['contact_info'])) {
                foreach ($validatedData['contact_info'] as $contactInfo) {
                    $contactDetail = $this->findOrCreateContactDetail($contactInfo);

                    if (! empty($contactInfo['translatable_info'])) {
                        $this->syncTranslatableInfo($contactInfo['translatable_info'], $contactDetail);
                    }

                    if (! empty($contactInfo['contacts'])) {
                        $this->updateContactDetailContacts($contactInfo['contacts'], $contactDetail);
                    }
                }
            }

            if (! empty($validatedData['deleted_contacts'])) {
                $this->contactDetailRepository->deleteWhereIn('id', $validatedData['deleted_contacts']);
            }

            if (! empty($validatedData['deleted_contact_types'])) {
                $this->contactDetailTypeRepository->deleteWhereIn('id', $validatedData['deleted_contact_types']);
            }

            DB::commit();

            return $this->contactDetailRepository->all();
        } catch (Exception $e) {
            DB::rollback();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    private function findOrCreateContactDetail(array $contactInfo): object
    {
        return isset($contactInfo['id'])
            ? $this->contactDetailRepository->find($contactInfo['id'])
            : $this->createContactDetail($contactInfo['translatable_info']);
    }

    private function createContactDetail(array $translatableInfo): object
    {
        $data = [
            'slug' => Helpers::generateSlug($this->contactDetailRepository->model, $translatableInfo['en']['name']),
        ];
        $contactDetail = $this->contactDetailRepository->create($data);
        $this->syncTranslatableInfo($translatableInfo, $contactDetail);

        return $contactDetail;
    }

    private function syncTranslatableInfo(array $translatableInfo, object $contactDetail): void
    {
        foreach ($translatableInfo as $lang => $data) {
            $languageId = $this->languageRepository->firstWhere(['locale' => $lang])->id;
            $data['language_id'] = $languageId;

            $contactDetail->translations()->updateOrCreate(
                ['language_id' => $languageId],
                $data
            );
        }
    }

    private function updateContactDetailContacts(array $contacts, object $contactDetail): void
    {
        foreach ($contacts as $contactData) {
            $contact = $contactDetail->contacts()->updateOrCreate(
                ['id' => $contactData['id'] ?? null],
                $contactData
            );

            if (! empty($contactData['translatable_info'])) {
                $this->syncTranslatableInfo($contactData['translatable_info'], $contact);
            }
        }
    }

    public function getContacts(array $data): object|false
    {
        try {
            $languageCode = $data['language_code'] ?? null;

            return $this->contactDetailRepository->getContacts($languageCode);
        } catch (Exception $e) {
            DB::rollback();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }
}
