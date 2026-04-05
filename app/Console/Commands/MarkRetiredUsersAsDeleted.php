<?php

namespace App\Console\Commands;

use App\Enums\DocumentTypeEnum;
use App\Models\LocalCountry;
use App\Models\LocalCountryRegion;
use App\Models\SiteCurrency;
use App\Models\UserQualification;
use App\Models\UserSettings;
use App\Models\Wallet;
use App\Repository\WalletRepositoryInterface;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class MarkRetiredUsersAsDeleted extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'users:mark-retired-deleted';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Marks retired users (retired = 2) from old-db as deleted (soft delete) in current DB, including their related data';

    protected WalletRepositoryInterface $walletRepository;

    public function __construct(WalletRepositoryInterface $walletRepository)
    {
        parent::__construct();
        $this->walletRepository = $walletRepository;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        try {
            DB::select('SET FOREIGN_KEY_CHECKS=0;');
            $users = DB::connection('old-db')->select('
                SELECT
                    users.id,
                    users.ssid,
                    users.pin,
                    users.parent_ssid,
                    users.points,
                    users.retired,
                    users.retired_at AS retired_at,
                    users.rank,
                    users.ranks_id,
                    users.editor_id,
                    users.phone_number,
                    users.email,
                    users.name,
                    users.nationality,
                    users.passport,
                    users.city,
                    users.address,
                    users.date_of_birth,
                    users.image,
                    users.author,
                    users.editor,
                    users.zip_code,
                    users.region,
                    users.country,
                    users.skype,
                    users.gender,
                    users.family_name,
                    users.surname,
                    users.email_verified_at,
                    users.password,
                    users.finance_password,
                    users.remember_token,
                    users.created_at AS user_created_at,
                    users.updated_at AS user_updated_at,
                     user_qualifications.qualification_id AS qualification_id,
                     user_qualifications.pos AS qualification_position,
                     user_qualifications.pgv AS pgv,
                     user_qualifications.tgv AS tgv,
                     user_qualifications.created_at AS qualification_created_at,
                     user_qualifications.updated_at AS qualification_updated_at
                FROM users
                LEFT JOIN user_qualifications
                    ON users.id = user_qualifications.user_id
                LEFT JOIN model_has_roles
                    ON users.id = model_has_roles.model_id
                WHERE retired = 2;
            ');

            DB::beginTransaction();
            DB::select('ALTER TABLE users AUTO_INCREMENT=1;');
            DB::select('ALTER TABLE user_settings AUTO_INCREMENT=1;');
            DB::select('ALTER TABLE user_qualifications AUTO_INCREMENT=1;');
            DB::select('ALTER TABLE wallets AUTO_INCREMENT=1;');
            $progressBar = $this->output->createProgressBar();
            $progressBar->setMaxSteps(count($users));
            $progressBar->start();
            foreach ($users as $user) {
                DB::insert('INSERT INTO
                    users (
                           id,
                           ssid,
                           parent_ssid,
                           registered_by,
                           point,
                           name,
                           email,
                           phone_number,
                           email_verified_at,
                           password,
                           finance_password,
                           rank_id,
                           retired,
                           remember_token,
                           created_at,
                           updated_at,
                           deleted_at
                    )
                    values (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [
                        $user->id,
                        DB::table('users')->where('ssid', $user->ssid)->exists()
                            ? $this->generateUniqueSsid()
                            : $user->ssid,
                        $user->parent_ssid,
                        $user->parent_ssid,
                        $user->points,
                        $user->name,
                        $user->email,
                        $user->phone_number,
                        $user->email_verified_at,
                        $user->password,
                        $user->finance_password,
                        $user->qualification_id,
                        $user->retired,
                        $user->remember_token,
                        $user->user_created_at,
                        $user->user_updated_at,
                        $user->retired_at ?: now()
                    ]
                );
                $documentType = DocumentTypeEnum::PASSPORT->value;
                if (ctype_digit($user->passport)) {
                    $documentType = DocumentTypeEnum::NATIONAL_ID->value;
                }

                $country = LocalCountry::query()->where('name', 'Egypt')->first();
                $region = LocalCountryRegion::query()->where('name', $user->city)->first();
                if (! $region) {
                    $region = LocalCountryRegion::query()->where('local_country_id', $country->id)->first();
                }

                $settingData = [
                    'user_id' => $user->id,
                    'birthdate' => $user->date_of_birth ?? '',
                    'local_country_id' => $country->id,
                    'local_country_region_id' => $region->id,
                    'document_type' => $documentType,
                    'document_number' => $user->passport ?? '',
                    'profile_image' => $user->image,
                    'document_image' => $user->image,
                    'address' => $user->address ?? 'No Address',
                ];

                UserSettings::query()->create($settingData);

                $qualificationData = [
                    'user_id' => $user->id,
                    'pos' => $user->qualification_position,
                    'pgv' => $user->pgv,
                    'tgv' => $user->tgv,
                    'follower_count' => $user->follower_count ?? 0,
                    'new_follower_count' => $user->new_follower_count ?? 0,
                    'active_follower_count' => $user->active_follower_count ?? 0,
                    'created_at' => $user->qualification_created_at,
                    'updated_at' => $user->qualification_created_at,
                ];

                UserQualification::query()->create($qualificationData);

                $userWallets = DB::connection('old-db')->select("
                    select *
                    from wallets where user_id = $user->id;
                ");
                foreach ($userWallets as $wallet) {
                    $currency = SiteCurrency::query()->where('name', $wallet->currency)->first();
                    $walletData = [
                        'id' => $wallet->id,
                        'user_id' => $user->id,
                        'site_currency_id' => $currency->id,
                        'name' => $wallet->name,
                        'type' => $wallet->type - 1,
                        'amount' => $wallet->amount,
                        'is_active' => $wallet->is_activated,
                        'pin_code' => $this->walletRepository->generatePinCode(),
                        'created_at' => $wallet->created_at,
                        'updated_at' => $wallet->updated_at,
                    ];
                    Wallet::query()->insert($walletData);
                }

                $progressBar->advance();
            }
            DB::commit();
            DB::select('SET FOREIGN_KEY_CHECKS=1;');
            $progressBar->finish();
            echo PHP_EOL;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e->getMessage());
        }

        return 0;

    }

    private function generateUniqueSsid(): int
    {
        $ssid = random_int(100000000, 999999999);
        $exists = DB::table('users')->where('ssid', $ssid)->exists();

        return $exists ? $this->generateUniqueSsid() : $ssid;
    }
}
