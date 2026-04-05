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
            CREATE PROCEDURE CalculateAllUserGftBonuses(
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
                DECLARE userPoint INT;
                DECLARE receiverWalletId INT;
                DECLARE gftBonusAmount FLOAT;
                DECLARE adminId INT;
                DECLARE adminWalletId INT;

                DECLARE userCursor CURSOR FOR
                    SELECT u.id, u.point, bw.id
                    FROM users u
                    JOIN wallets bw ON u.id = bw.user_id AND bw.type = walletType
                    WHERE u.point >= activePoint;

                DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = 1;


                SELECT u.id, bw.id INTO adminId, adminWalletId
                FROM users u
                JOIN wallets bw ON u.id = bw.user_id AND bw.type = walletType
                WHERE u.ssid = adminSsid;

                START TRANSACTION;

                OPEN userCursor;

                read_loop: LOOP
                    FETCH userCursor INTO userId, userPoint, receiverWalletId;
                    IF done THEN
                        LEAVE read_loop;
                    END IF;

                    SET gftBonusAmount = 0;

                    IF (userPoint >= 100 AND userPoint <= 199) THEN
                        SET gftBonusAmount = userPoint * 0.1;
                    ELSEIF (userPoint >= 200 AND userPoint <= 499) THEN
                        SET gftBonusAmount = userPoint * 0.2;
                    ELSEIF (userPoint >= 500) THEN
                        SET gftBonusAmount = userPoint * 0.4;
                    END IF;

                    IF (gftBonusAmount > 0) THEN
                        UPDATE wallets
                        SET amount = amount + gftBonusAmount
                        WHERE id = receiverWalletId;

                        UPDATE wallets
                        SET amount = amount - gftBonusAmount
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
                            receiverWalletId,
                            gftBonusAmount,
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
        DB::unprepared('DROP PROCEDURE IF EXISTS CalculateAllUserGftBonuses');
    }
};
