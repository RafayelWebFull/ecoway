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
            CREATE PROCEDURE CalculateAllUserGroupBonuses(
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
                DECLARE userSsid INT;
                DECLARE userRankId INT;
                DECLARE totalBonus FLOAT;
                DECLARE percent INT;
                DECLARE dirBonus FLOAT;
                DECLARE adminId INT;
                DECLARE adminWalletId INT;
                DECLARE tmpChildId INT;
                DECLARE tmpPoint FLOAT;
                DECLARE tmpPGV FLOAT;
                DECLARE tmpRankId INT;
                DECLARE tmpLevel INT;
                BLOCK1: BEGIN
                DECLARE userCursor CURSOR FOR
                    SELECT id, ssid, rank_id
                    FROM users
                    WHERE rank_id > 0;

                DECLARE childCursor CURSOR FOR
                    SELECT id, point, pgv, rank_id, level
                    FROM (
                             WITH RECURSIVE UserTree AS (
                                 SELECT
                                     id,
                                     ssid,
                                     parent_ssid,
                                     rank_id,
                                     point,
                                     0 AS level,
                                     1 AS continue_recursion
                                 FROM
                                     users
                                 WHERE id = userId

                                 UNION ALL

                                 SELECT
                                     u.id,
                                     u.ssid,
                                     u.parent_ssid,
                                     u.rank_id,
                                     u.point,
                                     CASE
                                         WHEN (u.rank_id = userRankId AND userRankId < 4)
                                             THEN ut.level
                                         WHEN (u.rank_id = 0 AND uq.pgv > 749)
                                             THEN ut.level
                                         ELSE ut.level + 1
                                         END AS level,
                                     CASE
                                         WHEN u.rank_id > 0 THEN 0
                                         ELSE 1
                                         END AS continue_recursion
                                 FROM
                                     users u
                                         JOIN UserTree ut ON u.parent_ssid = ut.ssid
                                         JOIN user_qualifications uq ON uq.user_id = u.id
                                 WHERE ut.continue_recursion = 1
                             )
                             SELECT UserTree.id, UserTree.point, uq.pgv, UserTree.rank_id, UserTree.level
                             FROM UserTree
                                      LEFT JOIN user_qualifications uq ON UserTree.id = uq.user_id
                             WHERE uq.pgv > 0 AND (
                                 (UserTree.rank_id = 0 AND UserTree.level = 1) OR
                                 (UserTree.rank_id > 0 AND UserTree.rank_id < 4) OR
                                 UserTree.id = userId
                                 )
                             ORDER BY UserTree.rank_id, UserTree.level
                         ) AS Result;

                DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = 1;

                SELECT u.id, w.id INTO adminId, adminWalletId
                FROM users u
                         JOIN wallets w ON u.id = w.user_id
                WHERE u.ssid = adminSsid AND w.type = walletType;

                START TRANSACTION;

                OPEN userCursor;

                read_loop: LOOP
                    FETCH userCursor INTO userId, userSsid, userRankId;
                    IF done THEN
                        LEAVE read_loop;
                    END IF;
                    BLOCK2: BEGIN

                    DECLARE CONTINUE HANDLER FOR NOT FOUND SET childDone = 1;

                    SET totalBonus = 0;
                    SET childDone = 0;

                    OPEN childCursor;

                    read_user_tree: LOOP
                        FETCH childCursor INTO tmpChildId, tmpPoint, tmpPGV, tmpRankId, tmpLevel;
                        IF childDone THEN
                            LEAVE read_user_tree;
                        END IF;

                        SET percent = 0;

                        IF userRankId >= 4 THEN
                            IF (tmpChildId = userId) THEN
                                SET percent = 24;
                                SET tmpPGV = tmpPoint;
                            ELSEIF (tmpRankId = 0 AND tmpLevel = 1) THEN
                                SET percent = 24;
                            ELSEIF tmpRankId = 1 THEN
                                SET percent = 18;
                            ELSEIF tmpRankId = 2 THEN
                                SET percent = 12;
                            ELSEIF tmpRankId = 3 THEN
                                SET percent = 6;
                            END IF;
                        ELSEIF userRankId = 3 THEN
                            IF (tmpChildId = userId) THEN
                                SET percent = 18;
                                SET tmpPGV = tmpPoint;
                            ELSEIF (tmpRankId = 0 AND tmpLevel = 1) THEN
                                SET percent = 18;
                            ELSEIF tmpRankId = 1 THEN
                                SET percent = 12;
                            ELSEIF tmpRankId = 2 THEN
                                SET percent = 6;
                            END IF;
                        ELSEIF userRankId = 2 THEN
                            IF (tmpChildId = userId) THEN
                                SET percent = 12;
                                SET tmpPGV = tmpPoint;
                            ELSEIF (tmpRankId = 0 AND tmpLevel = 1) THEN
                                SET percent = 12;
                            ELSEIF tmpRankId = 1 THEN
                                SET percent = 6;
                            END IF;
                        ELSEIF userRankId = 1 THEN
                            IF (tmpChildId = userId) THEN
                                SET percent = 6;
                                SET tmpPGV = tmpPoint;
                            ELSEIF (tmpRankId = 0 AND tmpLevel = 1) THEN
                                SET percent = 6;
                            END IF;
                        END IF;

                        SET dirBonus = (tmpPGV * percent) / 100;
                        SET totalBonus = totalBonus + dirBonus;
                    END LOOP;

                    CLOSE childCursor;

                    END BLOCK2;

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
                END BLOCK1;
            END;
        ');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS CalculateAllUserGroupBonuses');
    }
};
