<?php

namespace App\Services;

use App\Enums\BonusTypeEnum;
use App\Enums\Rank\RanksEnum;
use App\Enums\TransactionTypeEnum;
use App\Enums\WalletTypeEnum;
use App\Models\History;
use App\Models\Period;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class OldBonusService
{
    public const SUCCESS_AMOUNT = 50;

    public const MENTOR_BONUS_ABOVE = 20;

    public const COMPANY_BUDGET = 1000000;

    private array $ranksId = [];

    private array $userList = [];

    private array $userListNotActive = [];

    private array $userGroupDirectorIds = [];

    private array $dirBonusArray = [];

    public $PGV = [];

    public $TGV = [];

    public $arr = [];

    private array $actualMentorUsersList = [];

    public function startCheckBonuses(User $user): void
    {
        $this->countValues($user);
        $user->refresh();

        if ($user->singleHistory->point >= self::SUCCESS_AMOUNT) {
            $this->personalBonus($user->refresh());
            $this->presentBonus($user->refresh());
            $this->mentorBonus($user->refresh());
            $this->groupBonus($user->refresh());

            if (in_array($user->rank_id, History::HIGHER_DIRECTOR)) {
                $this->directorBonus($user->refresh());
                $this->travelBonus($user->refresh());
                $this->fastStartBonus($user->refresh());
            }

        }
    }

    public function personalBonus(User $user): void
    {
        $typeBonus = BonusTypeEnum::PERSONAL;
        $general = $user->wallet()->where('name', 'general')->firstOrFail();

        if ($user->singleHistory->point >= self::SUCCESS_AMOUNT) {
            $amount = $this->checkPercent($general->amount, $user);
            $transferAmount = $amount - $general->amount;
            Wallet::where('id', $general->id)->update(['amount' => $amount]);
            $this->transferBonus($user, $transferAmount, $general->type, $typeBonus);
        }
    }

    public function presentBonus(User $user): void
    {
        $typeBonus = BonusTypeEnum::GIFT;

        $points = $user->singleHistory->point;
        $bonus = $user->wallet()->where('name', 'bonus')->firstOrFail();

        // Need to clarify: in the future, the updated_at field should be shown as updated for those whose GFT is less than 100.
        if ($points >= 100 && $points <= 199) {
            $amount = $this->checkPresentPercent($points, $bonus->amount, 1);
            $transferAmount = $amount - $bonus->amount;
            Wallet::where('id', $bonus->id)->update(['amount' => $amount]);
            $this->transferBonus($user, $transferAmount, $bonus->type, $typeBonus);
        } elseif ($points >= 200 && $points <= 499) {
            $amount = $this->checkPresentPercent($points, $bonus->amount, 2);
            $transferAmount = $amount - $bonus->amount;
            Wallet::where('id', $bonus->id)->update(['amount' => $amount]);
            $this->transferBonus($user, $transferAmount, $bonus->type, $typeBonus);
        } elseif ($points >= 500) {
            $amount = $this->checkPresentPercent($points, $bonus->amount, 3);
            $transferAmount = $amount - $bonus->amount;
            Wallet::where('id', $bonus->id)->update(['amount' => $amount]);
            $this->transferBonus($user, $transferAmount, $bonus->type, $typeBonus);
        }
    }

    public function mentorBonus(User $user): void
    {
        $typeBonus = BonusTypeEnum::MENTOR;
        $mentorBonus = [];
        $children = $user->childrenTeam;

        $this->actualUsersList = [];

        $this->getInMentorsListUsers($children);
        $general = $user->wallet()->where('name', 'general')->firstOrFail();

        foreach ($this->actualMentorUsersList as $child) {
            if ($child->singleHistory->point >= self::SUCCESS_AMOUNT) {
                $cu = self::MENTOR_BONUS_ABOVE;
            } else {
                $cu = $child->singleHistory->point * 0.4;
            }

            $mentorBonus[] = $cu;
        }

        Wallet::where('id', $general->id)->update(['amount' => abs(array_sum($mentorBonus)) + $general->amount]);
        $this->transferBonus($user, abs(array_sum($mentorBonus)), $general->type, $typeBonus);
    }

    private function getInMentorsListUsers($children, $isNotFirstRound = false): void
    {
        $isActiveUserExist = false;

        foreach ($children as $child) {
            if ($child->singleHistory->point > 0) {
                $this->actualMentorUsersList[] = $child;
            }

            if ($isNotFirstRound && $child->singleHistory->point >= self::SUCCESS_AMOUNT) {
                $isActiveUserExist = true;
            }

            if (! $isActiveUserExist && $child->singleHistory->point < self::SUCCESS_AMOUNT) {
                $this->getInMentorsListUsers($child->childrenTeam, true);
            }
        }
    }

    public function groupBonus(User $user): void
    {
        $typeBonus = BonusTypeEnum::GROUP;
        $amount = [];
        $this->userList = [];
        $this->userListNotActive = [];
        $childrenStages = [];
        $percent = 0;
        $parent_percent = 0;

        foreach ($user->childrenTeam as $child) {
            if ($child->singleHistory->point >= self::SUCCESS_AMOUNT) {
                $childrenStages[] = $child;
            } else {
                $this->userListNotActive[] = $child;
                $this->toStructure($child, 'groupBonus');
            }
        }

        $childrenStages = array_merge($childrenStages, $this->userList, $this->userListNotActive);
        $parent_rank_id = $user->rank_id;

        if ($parent_rank_id == 1) {
            $parent_percent = 6;
        } elseif ($parent_rank_id == 2) {
            $parent_percent = 12;
        } elseif ($parent_rank_id == 3) {
            $parent_percent = 18;
        } elseif ($parent_rank_id >= 4) {
            $parent_percent = 24;
        }

        $userCheck = [];

        /** @var User $child */
        foreach ($childrenStages as $child) {
            $child = $child->refresh();
            $childRank = $child->rank_id;
            $isUnderDirector = false;

            foreach ($this->userGroupDirectorIds as $userGroupDirectorIds) {
                if ($isUnderDirector = $child->qualification()->where('pos', 'LIKE', "%.$userGroupDirectorIds%")->count()) {
                    break;
                }
            }

            if ($isUnderDirector) {
                continue;
            }

            if ($childRank >= RanksEnum::DIRECTOR_ID->value) {
                continue;
            }

            if (is_null($childRank) || $childRank == 0) {
                $percent = $parent_percent;
            } elseif ($childRank == 1) {
                $percent = $parent_percent - 6;
            } elseif ($childRank == 2) {
                $percent = $parent_percent - 12;
            } elseif ($childRank == 3) {
                $percent = $parent_percent - 18;
            }

            if ($child->singleHistory->point < self::SUCCESS_AMOUNT) {
                $amount[] = ($child->singleHistory->point * $percent) / 100;
            } else {
                $amount[] = ($child->singleHistory->pgv * $percent) / 100;
            }

            $userCheck[$child->ssid] = [
                $child->ssid,
                $child->qualification->pgv,
                $child->singleHistory->pgv,
                $percent,
                $childRank,
                'amount' => $child->singleHistory->point < self::SUCCESS_AMOUNT ? ($child->singleHistory->point * $percent) / 100 : ($child->singleHistory->pgv * $percent) / 100,
            ];

        }

        $wallet = $user->wallet()->where('name', 'general')->firstOrFail();
        $parent_amount = ($user->singleHistory->point * $parent_percent) / 100;
        $amount[] = $parent_amount;
        Wallet::where('id', $wallet->id)->update(['amount' => $wallet->amount + abs(array_sum($amount))]);
        $this->transferBonus($user, abs(array_sum($amount)), $wallet->type, $typeBonus);
    }

    public function directorBonus(User $user): void
    {
        $this->userList = [];
        $typeBonus = BonusTypeEnum::DIRECTOR;
        $users = $this->getDirectors($user);

        $this->dirBonusArray = [];
        $uIDs = [];

        foreach ($users as $child) {

            $uIDs[$child->id] = [
                $child->level,
                $child->qualification->pgv,
                $child->qualification->pos,
                $child->ssid,
            ];
            $this->countDirectorBonus($user->rank_id, $child);
        }

        $wallet = $user->wallet()->where('name', 'general')->firstOrFail();
        $wallet_amount = $user->wallet()->where('name', 'general')->firstOrFail()->amount;

        Wallet::where('id', $wallet->id)->update(['amount' => $wallet_amount + abs(array_sum($this->dirBonusArray))]);
        $this->transferBonus($user, abs(array_sum($this->dirBonusArray)), $wallet->type, $typeBonus);
    }

    public function getDirectors($user)
    {
        $users = $user->getFullTeamFromDB()->filter(function (User $item) use ($user) {
            return $item->rank_id >= RanksEnum::DIRECTOR_ID->value && $item->id != $user->id;
        })->sortBy(function (User $item) {
            return $item->qualification->pos;
        });

        $existUser = collect([]);

        foreach ($users as $item) {
            $exp = explode($user->id.'.', $item->qualification->pos);

            if (! isset($exp[1])) {
                continue;
            }

            $allIds = explode('.', $exp[1]);

            $levelA = 1;

            foreach ($allIds as $id) {
                if ($existUser->whereIn('id', $id)->count() > 0) {
                    $levelA++;
                }
            }

            if ($existUser->whereIn('id', $item->id)->count() < 1) {
                $existUser->push([
                    'id' => $item->id,
                    'level' => $levelA,
                ]);
            }

            $item->level = $levelA;
        }

        return $users;
    }

    public function eliteLeaderBonus(): void
    {
        $typeBonus1 = BonusTypeEnum::ELITE_LEADER;
        $typeBonus2 = BonusTypeEnum::ELITE_LEADER_2;
        $typeBonus3 = BonusTypeEnum::ELITE_LEADER_3;

        $eliteLeaders = User::whereIN('rank_id', History::ELITE_LEADER_PULL)->get()->toArray();
        $budget = null;

        if (is_null($budget)) {
            $budget = self::COMPANY_BUDGET;
        } else {
            $budget = $budget->budget;
        }

        if (! empty($eliteLeaders)) {
            $collect = collect($eliteLeaders);

            $for_EL1 = $this->getOnePercent($budget);
            $for_EL2 = $this->getOnePercent($budget);
            $for_EL3 = $this->getOnePercent($budget);

            if (count($collect) > 0) {
                $for_every_EL1_user = $for_EL1 / count($collect);

                foreach ($collect as $col) {
                    $amounts = Wallet::where('user_id', $col['id'])->where('name', 'general')->first();
                    $amount = $amounts['amount'] + $for_every_EL1_user;
                    $find_user = User::where('id', $col['id'])->first();
                    Wallet::where('user_id', $col['id'])->where('name', 'general')->update(['amount' => $amount]);
                    $this->transferBonus($find_user, $for_every_EL1_user, $amounts->type, $typeBonus1);
                }
            }

            $EL2_users = $collect->where('rank_id', RanksEnum::ELITE_LEADER2_ID->value)->all();
            $EL3_users = $collect->where('rank_id', RanksEnum::ELITE_LEADER3_ID->value)->all();
            $el_merged = array_merge($EL2_users, $EL3_users);

            if (count($el_merged) > 0) {
                $for_every_EL2_user = $for_EL2 / count($el_merged);

                foreach ($el_merged as $user) {
                    $amounts = Wallet::where('user_id', $user['id'])->where('name', 'general')->first();
                    $amount = $amounts['amount'] + $for_every_EL2_user;
                    $find_user = User::where('id', $user['id'])->first();
                    Wallet::where('user_id', $user['id'])->where('name', 'general')->update(['amount' => $amount]);
                    $this->transferBonus($find_user, $for_every_EL2_user, $amounts->type, $typeBonus2);
                }
            }

            $EL3_users = $collect->where('rank_id', RanksEnum::ELITE_LEADER3_ID->value)->all();
            if (count($EL3_users) > 0) {
                $for_every_EL3_user = $for_EL3 / count($EL3_users);

                foreach ($EL3_users as $user) {
                    $amounts = Wallet::where('user_id', $user['id'])->where('name', 'general')->firstOrFail();
                    $amount = $amounts['amount'] + $for_every_EL3_user;
                    $find_user = User::where('id', $user['id'])->first();
                    Wallet::where('user_id', $user['id'])->where('name', 'general')->update(['amount' => $amount]);
                    $this->transferBonus($find_user, $for_every_EL3_user, $amounts->type, $typeBonus3);
                }
            }
        }
    }

    public function travelBonus(User $user): void
    {
        $user_id = $user->id;
        $wallet_id = Wallet::where('user_id', $user_id)->where('type', WalletTypeEnum::TRAVEL->value)->first()->id;
        $histories = History::orderBy('id', 'desc')->where('user_id', $user_id)->where('wallet_id', $wallet_id)->take(2)->get();

        $PGV = $user->qualification->pgv;

        // To determine if this user has two or more records in the histories.
        if (count($histories) >= 2) {

            // Check if the rank of the previous month is not NULL.
            if (! is_null($histories->first()->rank_id)) {
                // TODO: This is incorrect. We need to check the last and the second-to-last month, but currently, it checks the last and the last month.
                // We check that the rank of the previous month and the updated rank of this month are Director or higher.
                if (in_array($histories->first()->rank_id, History::HIGHER_DIRECTOR) && in_array($user->rank_id, History::HIGHER_DIRECTOR)) {
                    $this->addTravelBonus($PGV, $user_id, $user);
                }
            }
        }
    }

    public function fastStartBonus(User $user): void
    {
        $typeBonus = BonusTypeEnum::FAST_START;
        $user_id = $user->id;
        $wallet_id = Wallet::where('user_id', $user_id)->where('type', WalletTypeEnum::GENERAL->value)->first()->id;

        // Find the first stage in which it was activated.

        $first_activation = History::orderBy('id')
            ->where('user_id', $user_id)
            ->where('wallet_id', $wallet_id)
            ->where('point', '>=', self::SUCCESS_AMOUNT)
            ->first();

        if (is_null($first_activation)) {
            return;
        }

        $first_activation = $first_activation->id;

        // We then find the next 3 elements.

        $next_histories = History::orderBy('id')
            ->where('user_id', $user_id)
            ->where('wallet_id', $wallet_id)
            ->where('id', '>', $first_activation)
            ->take(2)->get();

        if (count($next_histories) >= 2) {
            if ($next_histories[0]->pgv < 4000 && $next_histories[1]->pgv < 4000) {
                return;
            }
            if ($next_histories[0]->pgv >= 4000 && $next_histories[1]->pgv < 4000) {
                return;
            }
            if ($next_histories[0]->pgv < 4000 && $next_histories[1]->pgv >= 4000) {
                return;
            }
        }

        $firstBonus = $histories = History::orderBy('id')
            ->where('user_id', $user_id)
            ->where('pgv', '>=', '4000')
            ->where('wallet_id', $wallet_id)
            ->where('id', '>=', $first_activation)
            ->with(['ranks', 'user'])
            ->first();

        if (is_null($firstBonus)) {
            $firstBonus = $first_activation;
        } else {
            $firstBonus = $firstBonus->id;
        }

        $histories = History::orderBy('id')
            ->where('user_id', $user_id)
            ->where('wallet_id', $wallet_id)
            ->where('id', '>', $firstBonus)
            ->with(['ranks', 'user'])
            ->get();

        if ($histories->isEmpty()) {
            return;
        }

        foreach ($histories as $history) {

            if (! in_array($history->rank_id, History::HIGHER_DIRECTOR) || $history->pgv < 4000) {
                return;
            }
        }

        $transactions = Transaction::where('user_id_to', $user_id)->where('bonus_type', BonusTypeEnum::FAST_START->value)->get();

        if (! $transactions->isEmpty() && count($transactions) >= 5) {
            return;
        }

        if (in_array($user->rank_id, History::HIGHER_DIRECTOR) && in_array($histories->reverse()->first()->rank_id, History::HIGHER_DIRECTOR)) {
            $wallet = Wallet::where('user_id', $user_id)->where('type', WalletTypeEnum::GENERAL->value)->first();
            $user = User::where('id', $user_id)->first();
            Wallet::where('user_id', $user_id)->where('type', WalletTypeEnum::GENERAL->value)->update(['amount' => $wallet->amount + 200]);
            $this->transferBonus($user, 200, $wallet->type, $typeBonus);
        }
    }

    //////////////////////////////////////////////////////////////////////////////////////////////////////

    // START HELPER FUNCTIONS

    public function addTravelBonus($PGV, $user_id, $user)
    {
        $typeBonus = BonusTypeEnum::TRAVEL;
        $travel = Wallet::where('user_id', $user_id)->where('type', WalletTypeEnum::TRAVEL->value)->first();
        $prev_rank_id = User::where('id', $user_id)->first()->rank_id;  // Берем уже обновленный ранг

        if ($prev_rank_id == 4 && $PGV >= 6000) {
            $bonusAmount = 200;
        } elseif ($prev_rank_id == 5 && $PGV >= 4000) {
            $bonusAmount = 200;
        } elseif ($prev_rank_id == 6 && $PGV >= 4000) {
            $bonusAmount = 250;
        } elseif ($prev_rank_id == 7 && $PGV >= 4000) {
            $bonusAmount = 300;
        } elseif (in_array($prev_rank_id, History::HIGHER_LEADER) && $PGV >= 4000) {
            $bonusAmount = 300;
        } else {
            $bonusAmount = 0;
        }

        Wallet::where('user_id', $user_id)->where('type', WalletTypeEnum::TRAVEL->value)->update(['amount' => $travel->amount + $bonusAmount]);
        $this->transferBonus($user, $bonusAmount, $travel->type, $typeBonus);
    }

    public function checkPercent($amount, $parent)
    {
        $parent_points = $parent->singleHistory->point;

        return $amount + (($parent_points - OldBonusService::SUCCESS_AMOUNT) * 0.4);
    }

    // FOR PRESENT BONUS

    public function checkPresentPercent($points, $bonusAmount, $stage = null)
    {
        if ($stage == 1) {
            return $bonusAmount + $points * 0.1;
        } elseif ($stage == 2) {
            return $bonusAmount + $points * 0.2;
        } elseif ($stage == 3) {
            return $bonusAmount + $points * 0.4;
        }
    }

    public function toStructure($user, $status = null): Collection
    {
        $user->pos = $user->id;
        $this->addStagesDirector($user, $status);

        return collect($this->userList)->sortBy(function ($sort) {
            return $sort->pos;
        });
    }

    public function addStagesDirector($user, $status): null
    {
        $childes = $user->toArray() ? $user->child : null;

        if ($childes) {
            foreach ($childes as $key => $child) {
                if ($status == 'groupBonus') {
                    if (in_array($child->rank_id, History::LESS_DIRECTOR) || ! $child->rank_id) {

                        if ($child->singleHistory->point >= self::SUCCESS_AMOUNT && $child->parent->singleHistory->point < self::SUCCESS_AMOUNT) {

                            $child->pos = $user->pos ? $user->pos.'.'.$key : $child->parent->id.'.'.$key;
                            $child->pid = $user->pos ?: 1;
                            $child->level = count(explode('.', $child->pos)) - 1;
                            $this->userList[] = $child;

                            continue;
                        }

                        // We add up to the user whose status will already be active.
                        $this->userListNotActive[] = $child;
                    } else {
                        $this->userGroupDirectorIds[] = $child->id;
                    }
                }

                $this->addStagesDirector($child, $status);
            }
        }

        return null;
    }

    public function toStructureMentor($users)
    {
        $this->userList = [];
        $user = $users->first();
        $user->pos = $user->id;
        $this->addStagesMentor($users);
        $users = collect($this->userList)->sortBy(function ($sort) {
            return $sort->pos;
        });

        return $users;
    }

    public function addStagesMentor($user)
    {
        $childes = $user->toArray() ? $user->child : null;
        if ($childes) {
            foreach ($childes as $key => $child) {

                $child->pos = $user->pos ? $user->pos.'.'.$key : $child->parent->id.'.'.$key;
                $child->pid = $user->pos ? $user->pos : 1;
                $child->level = count(explode('.', $child->pos)) - 1;

                if ($child->level > 1 && $child->parent->singleHistory->point < self::SUCCESS_AMOUNT) {
                    array_push($this->userList, $child);
                }

                $this->addStagesMentor($child);
            }
        }

        return null;
    }

    public function countDirectorBonus($parent_ranks_id, $childrenStage): void
    {
        /** @var User $childrenStage */
        $percent = 0;

        if ($parent_ranks_id == RanksEnum::DIRECTOR_ID->value) {
            if ($childrenStage->level == 1) {
                $percent = 8;
            } elseif ($childrenStage->level == 2) {
                $percent = 6;
            } elseif ($childrenStage->level > 2) {
                $percent = 0;
            }

            $this->dirBonusArray[] = $this->countDirBonusPercent($childrenStage->qualification->pgv, $percent);
        } elseif ($parent_ranks_id == RanksEnum::DIRECTOR1_ID->value) {
            if ($childrenStage->level == 1) {
                $percent = 8;
            } elseif ($childrenStage->level == 2) {
                $percent = 6;
            } elseif ($childrenStage->level > 2) {
                $percent = 0;
            }

            $this->dirBonusArray[] = $this->countDirBonusPercent($childrenStage->qualification->pgv, $percent);
        } elseif ($parent_ranks_id == RanksEnum::DIRECTOR2_ID->value) {
            if ($childrenStage->level == 1) {
                $percent = 8;
            } elseif ($childrenStage->level == 2) {
                $percent = 6;
            } elseif ($childrenStage->level == 3) {
                $percent = 5;
            } elseif ($childrenStage->level > 3) {
                $percent = 0;
            }

            $this->dirBonusArray[] = $this->countDirBonusPercent($childrenStage->qualification->pgv, $percent);
        } elseif ($parent_ranks_id == RanksEnum::DIRECTOR3_ID->value) {
            if ($childrenStage->level == 1) {
                $percent = 8;
            } elseif ($childrenStage->level == 2) {
                $percent = 6;
            } elseif ($childrenStage->level == 3) {
                $percent = 5;
            } elseif ($childrenStage->level > 3) {
                $percent = 0;
            }

            $this->dirBonusArray[] = $this->countDirBonusPercent($childrenStage->qualification->pgv, $percent);
        } elseif ($parent_ranks_id == RanksEnum::LEADER_ID->value) {
            if ($childrenStage->level == 1) {
                $percent = 8;
            } elseif ($childrenStage->level == 2) {
                $percent = 6;
            } elseif ($childrenStage->level == 3 || $childrenStage->level == 4) {
                $percent = 5;
            } elseif ($childrenStage->level == 5) {
                $percent = 3;
            } elseif ($childrenStage->level > 5) {
                $percent = 0;
            }

            $this->dirBonusArray[] = $this->countDirBonusPercent($childrenStage->qualification->pgv, $percent);
        } elseif ($parent_ranks_id == RanksEnum::LEADER1_ID->value) {
            if ($childrenStage->level == 1) {
                $percent = 8;
            } elseif ($childrenStage->level == 2) {
                $percent = 6;
            } elseif ($childrenStage->level == 3 || $childrenStage->level == 4) {
                $percent = 5;
            } elseif ($childrenStage->level == 5 || $childrenStage->level == 6) {
                $percent = 3;
            } elseif ($childrenStage->level > 6) {
                $percent = 0;
            }

            $this->dirBonusArray[] = $this->countDirBonusPercent($childrenStage->qualification->pgv, $percent);
        } elseif ($parent_ranks_id == RanksEnum::LEADER2_ID->value) {
            if ($childrenStage->level == 1) {
                $percent = 8;
            } elseif ($childrenStage->level == 2) {
                $percent = 6;
            } elseif ($childrenStage->level == 3 || $childrenStage->level == 4) {
                $percent = 5;
            } elseif ($childrenStage->level == 5 || $childrenStage->level == 6) {
                $percent = 3;
            } elseif ($childrenStage->level == 7) {
                $percent = 2;
            } elseif ($childrenStage->level > 7) {
                $percent = 0;
            }

            $this->dirBonusArray[] = $this->countDirBonusPercent($childrenStage->qualification->pgv, $percent);
        } elseif ($parent_ranks_id == RanksEnum::LEADER3_ID->value) {
            if ($childrenStage->level == 1) {
                $percent = 8;
            } elseif ($childrenStage->level == 2) {
                $percent = 6;
            } elseif ($childrenStage->level == 3 || $childrenStage->level == 4) {
                $percent = 5;
            } elseif ($childrenStage->level == 5 || $childrenStage->level == 6) {
                $percent = 3;
            } elseif ($childrenStage->level == 7 || $childrenStage->level == 8) {
                $percent = 2;
            } elseif ($childrenStage->level > 8) {
                $percent = 0;
            }

            $this->dirBonusArray[] = $this->countDirBonusPercent($childrenStage->qualification->pgv, $percent);
        } elseif (in_array($parent_ranks_id, History::ELITE_LEADERS)) {
            if ($childrenStage->level == 1) {
                $percent = 8;
            } elseif ($childrenStage->level == 2) {
                $percent = 6;
            } elseif ($childrenStage->level == 3 || $childrenStage->level == 4) {
                $percent = 5;
            } elseif ($childrenStage->level == 5 || $childrenStage->level == 6) {
                $percent = 3;
            } elseif ($childrenStage->level == 7 || $childrenStage->level == 8) {
                $percent = 2;
            } elseif ($childrenStage->level == 9) {
                $percent = 1;
            } elseif ($childrenStage->level > 9) {
                $percent = 0;
            }

            $this->dirBonusArray[] = $this->countDirBonusPercent($childrenStage->qualification->pgv, $percent);
        }

    }

    public function countDirBonusPercent($PGV, $percent): float|int
    {
        if ($percent != 0) {
            return ($PGV * $percent) / 100;
        }

        return 0;
    }

    // Count which users with ranks are in this user's structure.

    public function getAllRanksOfUserTree($user): null
    {
        $childes = $user->toArray() ? $user->child : null;
        if ($childes) {
            foreach ($childes as $key => $child) {
                $this->ranksId[] = $child->rank_id;
                $this->getAllRanksOfUserTree($child);
            }
        }

        return null;
    }

    public function updateThisMonthRank($user): ?int
    {
        $pgv = (int) $user->qualification->pgv;
        $tgv = (int) $user->qualification->tgv;
        $ranks = array_count_values(array_filter($this->ranksId));
        $result = null;

        if ($pgv >= 750) {
            $result = 1;
        }
        if ($pgv >= 1500) {
            $result = 2;
        }
        if ($pgv >= 2500) {
            $result = 3;
        }
        if ($pgv >= 4000) {
            $result = 4;
        }

        if (array_key_exists(RanksEnum::DIRECTOR_ID->value, $ranks)) {
            $getCount = $ranks[RanksEnum::DIRECTOR_ID->value];
            if ($getCount >= 1 && $pgv >= 2000) {
                $result = 5;
            }
        }
        if (array_key_exists(RanksEnum::DIRECTOR_ID->value, $ranks)) {
            $getCount = $ranks[RanksEnum::DIRECTOR_ID->value];
            if ($getCount >= 2 && $pgv >= 1500) {
                $result = 6;
            }
        }
        if (array_key_exists(RanksEnum::DIRECTOR_ID->value, $ranks)) {
            $getCount = $ranks[RanksEnum::DIRECTOR_ID->value];
            if ($getCount >= 3 && $pgv >= 1000) {
                $result = 7;
            }
        }
        if (array_key_exists(RanksEnum::DIRECTOR_ID->value, $ranks)) {
            $getCount = $ranks[RanksEnum::DIRECTOR_ID->value];
            if ($getCount >= 4 && $pgv >= 1000) {
                $result = 8;
            }
        }
        if (array_key_exists(RanksEnum::DIRECTOR_ID->value, $ranks) &&
            array_key_exists(RanksEnum::DIRECTOR3_ID->value, $ranks)) {
            $getCount = $ranks[RanksEnum::DIRECTOR_ID->value];
            $getCountDir3 = $ranks[RanksEnum::DIRECTOR3_ID->value];
            if ($getCount >= 3 &&
                $getCountDir3 >= 1 &&
                $pgv >= 1000) {
                $result = 9;
            }
        }
        if (array_key_exists(RanksEnum::DIRECTOR_ID->value, $ranks) &&
            array_key_exists(RanksEnum::DIRECTOR3_ID->value, $ranks)) {
            $getCount = $ranks[RanksEnum::DIRECTOR_ID->value];
            $getCountDir3 = $ranks[RanksEnum::DIRECTOR3_ID->value];
            if ($getCount >= 3 &&
                $getCountDir3 >= 2 &&
                $tgv >= 60000 &&
                $pgv >= 1000) {
                $result = 10;
            }
        }
        if (array_key_exists(RanksEnum::DIRECTOR_ID->value, $ranks) &&
            array_key_exists(RanksEnum::DIRECTOR3_ID->value, $ranks)) {
            $getCount = $ranks[RanksEnum::DIRECTOR_ID->value];
            $getCountDir3 = $ranks[RanksEnum::DIRECTOR3_ID->value];
            if ($getCount >= 3 &&
                $getCountDir3 >= 3 &&
                $tgv >= 100000 &&
                $pgv >= 1000) {
                $result = 11;
            }
        }
        if (array_key_exists(RanksEnum::DIRECTOR_ID->value, $ranks) &&
            array_key_exists(RanksEnum::DIRECTOR3_ID->value, $ranks) &&
            array_key_exists(RanksEnum::LEADER_ID->value, $ranks)) {
            $getCount = $ranks[RanksEnum::DIRECTOR_ID->value];
            $getCountDir3 = $ranks[RanksEnum::DIRECTOR3_ID->value];
            $getCountLeader = $ranks[RanksEnum::LEADER_ID->value];
            if ($getCount >= 3 &&
                $getCountDir3 >= 2 &&
                $getCountLeader >= 3 &&
                $tgv >= 150000 &&
                $pgv >= 1000) {
                $result = 12;
            }
        }
        if (array_key_exists(RanksEnum::DIRECTOR_ID->value, $ranks) &&
            array_key_exists(RanksEnum::DIRECTOR3_ID->value, $ranks) &&
            array_key_exists(RanksEnum::LEADER2_ID->value, $ranks) &&
            array_key_exists(RanksEnum::ELITE_LEADER_ID->value, $ranks)) {
            $getCount = $ranks[RanksEnum::DIRECTOR_ID->value];
            $getCountDir3 = $ranks[RanksEnum::DIRECTOR3_ID->value];
            $getCountLeader2 = $ranks[RanksEnum::LEADER2_ID->value];
            $getCountEliteLeader = $ranks[RanksEnum::ELITE_LEADER_ID->value];
            if ($getCount >= 3 &&
                $getCountDir3 >= 2 &&
                $getCountLeader2 >= 1 &&
                $getCountEliteLeader >= 1 &&
                $tgv >= 300000 &&
                $pgv >= 1000) {
                $result = 13;
            }
        }
        if (array_key_exists(RanksEnum::DIRECTOR_ID->value, $ranks) &&
            array_key_exists(RanksEnum::DIRECTOR3_ID->value, $ranks) &&
            array_key_exists(RanksEnum::LEADER2_ID->value, $ranks) &&
            array_key_exists(RanksEnum::ELITE_LEADER_ID->value, $ranks)) {
            $getCount = $ranks[RanksEnum::DIRECTOR_ID->value];
            $getCountDir3 = $ranks[RanksEnum::DIRECTOR3_ID->value];
            $getCountLeader2 = $ranks[RanksEnum::LEADER2_ID->value];
            $getCountEliteLeader = $ranks[RanksEnum::ELITE_LEADER_ID->value];
            if ($getCount >= 3 &&
                $getCountDir3 >= 2 &&
                $getCountLeader2 >= 1 &&
                $getCountEliteLeader >= 2 &&
                $tgv >= 500000 &&
                $pgv >= 1000) {
                $result = 14;
            }
        }
        if (array_key_exists(RanksEnum::DIRECTOR_ID->value, $ranks) &&
            array_key_exists(RanksEnum::DIRECTOR3_ID->value, $ranks) &&
            array_key_exists(RanksEnum::LEADER2_ID->value, $ranks) &&
            array_key_exists(RanksEnum::ELITE_LEADER_ID->value, $ranks)) {
            $getCount = $ranks[RanksEnum::DIRECTOR_ID->value];
            $getCountDir3 = $ranks[RanksEnum::DIRECTOR3_ID->value];
            $getCountLeader2 = $ranks[RanksEnum::LEADER2_ID->value];
            $getCountEliteLeader = $ranks[RanksEnum::ELITE_LEADER_ID->value];
            if ($getCount >= 3 &&
                $getCountDir3 >= 2 &&
                $getCountLeader2 >= 1 &&
                $getCountEliteLeader >= 3 &&
                $tgv >= 1000000 &&
                $pgv >= 1000) {
                $result = 15;
            }
        }

        return $result;
    }

    public function countValues(User $user): void
    {
        $this->PGV = $user->qualification->pgv;
        $this->TGV = $user->qualification->tgv;
    }

    public function getOnePercent($budget): float
    {
        return $budget * 0.01;
    }

    public function checkRank($user): void
    {
        //        $this->ranksId = [];
        //        $this->getAllRanksOfUserTree($user);
        //        $result = $this->updateThisMonthRank($user);
        $user->update(['rank_id' => $user->rank_id]);
    }

    public function addToHistory($users): void
    {
        $superUser = User::role('super-admin')->first();

        $periodId = Period::query()->orderBy('id', 'desc')->first()->id;
        $now = Carbon::now();

        // Iterator: start with superUser, then continue with the original `$users` collection
        $historyIterator = $superUser
            ? collect([$superUser])->concat($users)
            : $users;

        foreach ($historyIterator->chunk(1000) as $usersChunk) {
            $histories = [];

            foreach ($usersChunk as $user) {
                foreach ($user->wallet ?? [] as $wallet) {
                    $histories[] = [
                        'user_id' => $user->id,
                        'period_id' => $periodId,
                        'rank_id' => $user->rank_id,
                        'wallet_id' => $wallet->id,
                        'amount' => $wallet->amount,
                        'point' => $user->point ?? 0,
                        'pgv' => $user->getSafePGV() ?? 0,
                        'tgv' => $user->getSafeTGV() ?? 0,
                        'is_active' => (bool) ($user->point ?? 0),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            if (! empty($histories)) {
                DB::table('histories')->insert($histories);
            }
        }
    }

    private function transferBonus($parent, $amount, $type, $typeBonus = null): void
    {
        if ($amount == 0) {
            return;
        }

        $superUser = User::role('super-admin')->first();

        DB::transaction(function () use ($parent, $superUser, $type, $amount, $typeBonus) {

            $wallet = $parent->wallet()->where('type', $type)->first();
            $walletFrom = $superUser->wallet()->where('type', $type)->firstOrFail();

            Transaction::create([
                'user_id_from' => $superUser->id,
                'user_id_to' => $parent->id,
                'wallet_id_from' => $walletFrom->id,
                'wallet_id_to' => $wallet->id,
                'amount' => $amount,
                'type' => TransactionTypeEnum::E_WALLET->value,
                'wallet_type' => $wallet->type,
                'currency_type' => $wallet->type,
                'bonus_type' => $typeBonus->value,
                'description' => $typeBonus->label(),
            ]);

            $walletFrom->amount -= $amount;
            $walletFrom->save();

        });
    }
    // END HELPER FUNCTIONS

    ////////////////////////////////////////////////////////////////////////////////////////////////
}
