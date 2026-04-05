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
            CREATE PROCEDURE CalculateAllUserMentorBonuses(
                IN periodId INT,
                IN activePoint INT,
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
                DECLARE userSsid INT;
                DECLARE totalBonus FLOAT;
                DECLARE adminId INT;
                DECLARE adminWalletId INT;

                DECLARE userCursor CURSOR FOR
                    SELECT id, ssid
                    FROM users;

                DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = 1;

                SELECT u.id, w.id INTO adminId, adminWalletId
                FROM users u
                         JOIN wallets w ON u.id = w.user_id
                WHERE u.ssid = adminSsid AND w.type = walletType;

                START TRANSACTION;

                OPEN userCursor;

                read_loop: LOOP
                    FETCH userCursor INTO userId, userSsid;
                    IF done THEN
                        LEAVE read_loop;
                    END IF;

                    SET totalBonus = 0;

                    WITH RECURSIVE UserTree AS (
                        SELECT
                            id,
                            ssid,
                            parent_ssid,
                            point,
                            0 AS level
                        FROM users
                        WHERE ssid = userSsid AND point > 0

                        UNION ALL

                        SELECT
                            u.id,
                            u.ssid,
                            u.parent_ssid,
                            u.point,
                            ut.level + 1
                        FROM users u
                                 JOIN UserTree ut ON u.parent_ssid = ut.ssid
                        WHERE u.point > 0 AND (ut.point < activePoint OR ut.level = 0)
                    )
                    SELECT SUM(
                                   CASE
                                       WHEN point >= activePoint THEN 20
                                       ELSE point * 0.4
                                       END
                           ) INTO totalBonus
                    FROM UserTree
                    WHERE level > 0;

                    IF (totalBonus > 0) then
                        UPDATE wallets
                        SET amount = amount + totalBonus
                        WHERE user_id = userId AND type = walletType;

                        UPDATE wallets
                        SET amount = amount - totalBonus
                        WHERE id = adminWalletId;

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
        DB::unprepared('DROP PROCEDURE IF EXISTS CalculateAllUserMentorBonuses');
    }
};
