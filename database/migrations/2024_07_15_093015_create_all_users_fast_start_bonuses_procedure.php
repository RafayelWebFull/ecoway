<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::unprepared('
            CREATE PROCEDURE CalculateAllUserFastStartBonuses(
                IN periodId INT,
                IN totalBonus FLOAT,
                IN type INT,
                IN walletType INT,
                IN currencyType INT,
                IN bonusType INT,
                IN description VARCHAR(255),
                IN adminSsid INT,
                IN DIRECTOR_ID INT,
                IN MIN_PERIODS_CNT INT,
                IN MAX_PERIODS_CNT INT
            )
            BEGIN
                DECLARE done INT DEFAULT 0;
                DECLARE userId INT;
                DECLARE adminId INT;
                DECLARE adminWalletId INT;

                DECLARE userCursor CURSOR FOR
                    SELECT user_id
                    FROM (
                             SELECT user_id, rank_id, pgv, COUNT(*) AS num_records
                             FROM histories
                             GROUP BY user_id
                         ) AS uh
                    WHERE uh.num_records >= MIN_PERIODS_CNT AND
                          uh.num_records <= MAX_PERIODS_CNT AND
                          uh.rank_id >= DIRECTOR_ID;

                DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = 1;

                SELECT u.id, w.id
                INTO adminId, adminWalletId
                FROM users u
                JOIN wallets w ON u.id = w.user_id
                WHERE u.ssid = adminSsid AND w.type = walletType;

                START TRANSACTION;

                OPEN userCursor;

                read_loop: LOOP
                    FETCH userCursor INTO userId;
                    IF done THEN
                        LEAVE read_loop;
                    END IF;

                    UPDATE wallets
                    SET amount = amount + totalBonus
                    WHERE user_id = userId AND type = walletType;

                    UPDATE wallets
                    SET amount = amount - totalBonus
                    WHERE user_id = adminId AND type = walletType;

                    INSERT INTO transactions (
                        period_id,
                        user_id_from,
                        user_id_to,
                        wallet_id_from,
                        wallet_id_to,
                        amount,
                        type,
                        wallet_type,
                        currency_type,
                        bonus_type,
                        description,
                        created_at,
                        updated_at
                    )
                    VALUES (
                        periodId,
                        adminId,
                        userId,
                        adminWalletId,
                        (
                            SELECT id FROM wallets
                            WHERE user_id = userId AND type = walletType LIMIT 1
                        ),
                        totalBonus,
                        type,
                        walletType,
                        currencyType,
                        bonusType,
                        description,
                        NOW(),
                        NOW()
                    );

                END LOOP;

                CLOSE userCursor;

                COMMIT;
            END;
        ');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS CalculateAllUserFastStartBonuses');
    }
};
