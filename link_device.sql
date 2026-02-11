-- ربط الجهاز GS-006-PQR بحساب المستخدم
-- استبدل YOUR_USER_ID برقم المستخدم الخاص بك

-- أولاً: معرفة رقم المستخدم
SELECT user_id, name, email FROM users;

-- ثانياً: ربط الجهاز بالمستخدم (استبدل 1 برقم المستخدم الصحيح)
UPDATE devices 
SET user_id = 1, 
    device_name = 'Kitchen Gas Sensor',
    location = 'المطبخ',
    status = 'offline',
    claimed_at = NOW()
WHERE device_uid = 'GS-006-PQR';

-- ثالثاً: التحقق من الربط
SELECT * FROM devices WHERE device_uid = 'GS-006-PQR';

-- رابعاً: التحقق من وصول القراءات
SELECT * FROM sensor_data WHERE device_id = (
    SELECT device_id FROM devices WHERE device_uid = 'GS-006-PQR'
) ORDER BY reading_time DESC LIMIT 5;
