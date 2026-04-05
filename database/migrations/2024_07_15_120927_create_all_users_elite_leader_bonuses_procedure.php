<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::unprepared('
            CREATE PROCEDURE CalculateAllUserEliteLeaderBonuses(
                IN periodId INT,
                IN EL1_ID INT,
                IN type INT,
                IN walletType INT,
                IN currencyType INT,
                IN bonusType INT,
                IN description VARCHAR(255),
                IN adminSsid INT,
                IN totalBonus FLOAT
            )
            BEGIN
                DECLARE done INT DEFAULT 0;
                DECLARE userId INT;
                DECLARE userRankId INT;
                DECLARE adminId INT;
                DECLARE adminWalletId INT;
                DECLARE numUsersEL1 INT;
                DECLARE numUsersEL2 INT;
                DECLARE numUsersEL3 INT;
                DECLARE userBonus FLOAT;

                DECLARE userCursor CURSOR FOR
                    SELECT id, rank_id
                    FROM users
                    WHERE rank_id >= EL1_ID;

                DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = 1;

                SELECT COUNT(*) INTO numUsersEL1
                FROM users
                WHERE rank_id >= EL1_ID;

                SELECT COUNT(*) INTO numUsersEL2
                FROM users
                WHERE rank_id >= EL1_ID + 1;

                SELECT COUNT(*) INTO numUsersEL3
                FROM users
                WHERE rank_id = EL1_ID + 2;

                SELECT u.id, w.id
                INTO adminId, adminWalletId
                FROM users u
                         JOIN wallets w ON u.id = w.user_id
                WHERE u.ssid = adminSsid AND w.type = walletType;

                START TRANSACTION;

                OPEN userCursor;

                read_loop: LOOP
                    FETCH userCursor INTO userId, userRankId;
                    IF done THEN
                        LEAVE read_loop;
                    END IF;

                    SET userBonus = 0;

                    IF userRankId = EL1_ID THEN
                        SET userBonus = (totalBonus * 0.01) / numUsersEL1;
                    END IF;
                    IF userRankId = EL1_ID + 1 THEN
                        SET userBonus = userBonus + (totalBonus * 0.01) / numUsersEL2;
                    END IF;
                    IF userRankId = EL1_ID + 2 THEN
                        SET userBonus = userBonus + (totalBonus * 0.01) / numUsersEL3;
                    ELSE
                        SET userBonus = 0;
                    END IF;

                    UPDATE wallets
                    SET amount = amount + userBonus
                    WHERE user_id = userId AND type = walletType;

                    UPDATE wallets
                    SET amount = amount - userBonus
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
                        userBonus,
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
        DB::unprepared('DROP PROCEDURE IF EXISTS CalculateAllUserEliteLeaderBonuses');
    }
};
