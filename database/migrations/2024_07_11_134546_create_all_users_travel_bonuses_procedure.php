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
            CREATE PROCEDURE CalculateAllUserTravelBonuses(
                IN periodId INT,
                IN prevPeriodId INT,
                IN type INT,
                IN walletType INT,
                IN currencyType INT,
                IN bonusType INT,
                IN description VARCHAR(255),
                IN adminSsid INT
            )
            BEGIN
                DECLARE done INT DEFAULT 0;
                DECLARE userId INT;
                DECLARE userRankId INT;
                DECLARE userPGV FLOAT;
                DECLARE oldRankId INT;
                DECLARE oldPGV FLOAT;
                DECLARE totalBonus FLOAT;
                DECLARE adminId INT;
                DECLARE adminWalletId INT;

                DECLARE userCursor CURSOR FOR
                    SELECT users.id as id, rank_id, pgv
                    FROM users
                    LEFT JOIN user_qualifications
                    ON users.id = user_qualifications.user_id
                    WHERE rank_id >= 4;

                DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = 1;

                SELECT u.id, w.id
                INTO adminId, adminWalletId
                FROM users u
                JOIN wallets w ON u.id = w.user_id
                WHERE u.ssid = adminSsid AND w.type = walletType;

                START TRANSACTION;

                OPEN userCursor;

                read_loop: LOOP
                    FETCH userCursor INTO userId, userRankId, userPGV;
                    IF done THEN
                        LEAVE read_loop;
                    END IF;

                    SET totalBonus = 0;

                    SELECT rank_id, pgv
                    INTO oldRankId, oldPGV
                    FROM histories
                    WHERE period_id = prevPeriodId AND user_id = userId
                    LIMIT 1;

                    IF (userRankId = 4 AND userPGV >= 6000) THEN
                        IF (oldRankId >= 4 AND oldPGV >= 6000) THEN
                            SET totalBonus = 200;
                        END IF;
                    ELSEIF (userRankId = 5 AND userPGV >= 4000) THEN
                        IF (oldRankId >= 5 AND oldPGV >= 4000) THEN
                            SET totalBonus = 200;
                        END IF;
                    ELSEIF (userRankId = 6 AND userPGV >= 4000) THEN
                        IF (oldRankId >= 6 AND oldPGV >= 4000) THEN
                            SET totalBonus = 250;
                        END IF;
                    ELSEIF (userRankId >= 7 AND userPGV >= 4000) THEN
                        IF (oldRankId >= 7 AND oldPGV >= 4000) THEN
                            SET totalBonus = 300;
                        END IF;
                    END IF;
                    IF totalBonus > 0 THEN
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
                    END IF;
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
        DB::unprepared('DROP PROCEDURE IF EXISTS CalculateAllUserTravelBonuses');
    }
};
