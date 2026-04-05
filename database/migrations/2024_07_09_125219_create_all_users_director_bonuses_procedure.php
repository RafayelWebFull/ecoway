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
            CREATE PROCEDURE CalculateAllUserDirectorBonuses(
                IN periodId INT,
                IN type INT,
                IN walletType INT,
                IN currencyType INT,
                IN bonusType INT,
                IN description VARCHAR(255),
                IN adminSsid INT
            )
            BEGIN
                DECLARE done INT DEFAULT 0;
                DECLARE childDone INT DEFAULT 0;
                DECLARE userId INT;
                DECLARE userRankId INT;
                DECLARE totalBonus FLOAT;
                DECLARE percent INT;
                DECLARE dirBonus FLOAT;
                DECLARE adminId INT;
                DECLARE adminWalletId INT;
                DECLARE tmpPGV FLOAT;
                DECLARE tmpLevel INT;

                BLOCK1: BEGIN

                DECLARE userCursor CURSOR FOR
                    SELECT id, rank_id
                    FROM users
                    WHERE rank_id >= 4;

                DECLARE childCursor CURSOR FOR
                    SELECT pgv, level
                    FROM (
                         WITH RECURSIVE UserTree AS (
                             SELECT
                                 id,
                                 ssid,
                                 parent_ssid,
                                 rank_id,
                                 0 AS level
                             FROM users
                             WHERE id = userId

                             UNION ALL

                             SELECT
                                 u.id,
                                 u.ssid,
                                 u.parent_ssid,
                                 u.rank_id,
                                 CASE
                                     WHEN ut.rank_id < 4 THEN ut.level
                                     ELSE ut.level + 1
                                     END AS level
                             FROM users u
                             JOIN UserTree ut ON u.parent_ssid = ut.ssid
                         )
                         SELECT pgv, level
                         FROM UserTree
                         LEFT JOIN user_qualifications
                         ON UserTree.id = user_qualifications.user_id
                         WHERE level > 0 AND rank_id >3
                ) AS Result;

                DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = 1;

                SELECT u.id, w.id INTO adminId, adminWalletId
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

                    BLOCK2: BEGIN

                    DECLARE CONTINUE HANDLER FOR NOT FOUND SET childDone = 1;

                    SET totalBonus = 0;
                    SET childDone = 0;

                    OPEN childCursor;

                    read_user_tree: LOOP
                        FETCH childCursor INTO tmpPGV, tmpLevel;
                        IF childDone THEN
                            LEAVE read_user_tree;
                        END IF;

                        SET dirBonus = 0;
                        SET percent = 0;

                        IF userRankId = 4 THEN
                            IF tmpLevel = 1 THEN
                                SET percent = 8;
                            ELSEIF tmpLevel = 2 THEN
                                SET percent = 6;
                            ELSE
                                SET percent = 0;
                            END IF;
                        ELSEIF userRankId = 5 THEN
                            IF tmpLevel = 1 THEN
                                SET percent = 8;
                            ELSEIF tmpLevel = 2 THEN
                                SET percent = 6;
                            ELSE
                                SET percent = 0;
                            END IF;
                        ELSEIF userRankId = 6 THEN
                            IF tmpLevel = 1 THEN
                                SET percent = 8;
                            ELSEIF tmpLevel = 2 THEN
                                SET percent = 6;
                            ELSEIF tmpLevel = 3 THEN
                                SET percent = 5;
                            ELSE
                                SET percent = 0;
                            END IF;
                        ELSEIF userRankId = 7 THEN
                            IF tmpLevel = 1 THEN
                                SET percent = 8;
                            ELSEIF tmpLevel = 2 THEN
                                SET percent = 6;
                            ELSEIF tmpLevel = 3 THEN
                                SET percent = 5;
                            ELSE
                                SET percent = 0;
                            END IF;
                        ELSEIF userRankId = 8 THEN
                            IF tmpLevel = 1 THEN
                                SET percent = 8;
                            ELSEIF tmpLevel = 2 THEN
                                SET percent = 6;
                            ELSEIF tmpLevel = 3 OR tmpLevel = 4 THEN
                                SET percent = 5;
                            ELSEIF tmpLevel = 5 THEN
                                SET percent = 3;
                            ELSE
                                SET percent = 0;
                            END IF;
                        ELSEIF userRankId = 9 THEN
                            IF tmpLevel = 1 THEN
                                SET percent = 8;
                            ELSEIF tmpLevel = 2 THEN
                                SET percent = 6;
                            ELSEIF tmpLevel = 3 OR tmpLevel = 4 THEN
                                SET percent = 5;
                            ELSEIF tmpLevel = 5 OR tmpLevel = 6 THEN
                                SET percent = 3;
                            ELSE
                                SET percent = 0;
                            END IF;
                        ELSEIF userRankId = 10 THEN
                            IF tmpLevel = 1 THEN
                                SET percent = 8;
                            ELSEIF tmpLevel = 2 THEN
                                SET percent = 6;
                            ELSEIF tmpLevel = 3 OR tmpLevel = 4 THEN
                                SET percent = 5;
                            ELSEIF tmpLevel = 5 OR tmpLevel = 6 THEN
                                SET percent = 3;
                            ELSEIF tmpLevel = 7 THEN
                                SET percent = 2;
                            ELSE
                                SET percent = 0;
                            END IF;
                        ELSEIF userRankId = 11 THEN
                            IF tmpLevel = 1 THEN
                                SET percent = 8;
                            ELSEIF tmpLevel = 2 THEN
                                SET percent = 6;
                            ELSEIF tmpLevel = 3 OR tmpLevel = 4 THEN
                                SET percent = 5;
                            ELSEIF tmpLevel = 5 OR tmpLevel = 6 THEN
                                SET percent = 3;
                            ELSEIF tmpLevel = 7 OR tmpLevel = 8 THEN
                                SET percent = 2;
                            ELSE
                                SET percent = 0;
                            END IF;
                        ELSEIF userRankId IN (12, 13, 14, 15) THEN
                            IF tmpLevel = 1 THEN
                                SET percent = 8;
                            ELSEIF tmpLevel = 2 THEN
                                SET percent = 6;
                            ELSEIF tmpLevel = 3 OR tmpLevel = 4 THEN
                                SET percent = 5;
                            ELSEIF tmpLevel = 5 OR tmpLevel = 6 THEN
                                SET percent = 3;
                            ELSEIF tmpLevel = 7 OR tmpLevel = 8 THEN
                                SET percent = 2;
                            ELSEIF tmpLevel = 9 THEN
                                SET percent = 1;
                            ELSE
                                SET percent = 0;
                            END IF;
                        END IF;

                        SET dirBonus = (tmpPGV * percent) / 100;
                        SET totalBonus = totalBonus + dirBonus;
                    END LOOP;

                    CLOSE childCursor;

                    END BLOCK2;

                    IF (totalBonus > 0) then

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
                END BLOCK1;
            END;
        ');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS CalculateAllUserDirectorBonuses');
    }
};
