<?php

namespace App\Services\Retired;

use App\Repository\UserQualificationRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use App\Traits\HandlesUserRetirement;

final readonly class RetiredUserService
{
    use HandlesUserRetirement;

    public function __construct(
        private UserRepositoryInterface $userRepository,
        private UserQualificationRepositoryInterface $userQualificationRepository,
    ) {}

    public function removeRetiredUsers(object $user): void
    {
        $this->processUserRemoval($user, $this->userRepository, $this->userQualificationRepository);
    }

    public function getRetireNeverActive(): object
    {
        return $this->userRepository->getNeverActiveUsersForSetReadyToRetired();
    }

    public function getRetireRecentlyNonactive(): object
    {
        return $this->userRepository->getRecentlyNonactiveUsersForSetReadyToRetired();
    }

    public function setRetired($users): void
    {
        $this->userRepository->setRetired($users);
    }
}
