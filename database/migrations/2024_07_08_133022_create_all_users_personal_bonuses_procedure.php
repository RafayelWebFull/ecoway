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
            CREATE PROCEDURE CalculateAllUserPersonalBonuses(
                IN periodId INT,
                IN activePoint INT,
                IN personalBonusPercent INT,
                IN type INT,
                IN walletType INT,
                IN currencyType INT,
                IN bonusType INT,
                IN description VARCHAR(255),
                IN adminSsid VARCHAR(255)
            )
            BEGIN
                DECLARE done INT DEFAULT 0;
                DECLARE userId INT;
                DECLARE userPoint INT;
                DECLARE receiverWalletId INT;
                DECLARE personalBonus FLOAT;
                DECLARE adminId INT;
                DECLARE adminWalletId INT;

                DECLARE userCursor CURSOR FOR
                    SELECT u.id, u.point, w.id
                    FROM users u
                             JOIN wallets w ON u.id = w.user_id
                    WHERE w.type = walletType AND u.point >= activePoint;

                DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = 1;


                SELECT u.id, w.id INTO adminId, adminWalletId
                FROM users u
                         JOIN wallets w ON u.id = w.user_id
                WHERE u.ssid = adminSsid AND w.type = walletType;

                START TRANSACTION;

                OPEN userCursor;

                read_loop: LOOP
                    FETCH userCursor INTO userId, userPoint, receiverWalletId;
                    IF done THEN
                        LEAVE read_loop;
                    END IF;

                    SET personalBonus = (userPoint - activePoint) * personalBonusPercent / 100;

                    UPDATE wallets
                    SET amount = amount + personalBonus
                    WHERE id = receiverWalletId;

                    UPDATE wallets
                    SET amount = amount - personalBonus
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
                        personalBonus,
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
        DB::unprepared('DROP PROCEDURE IF EXISTS CalculateAllUserPersonalBonuses');
    }
};
