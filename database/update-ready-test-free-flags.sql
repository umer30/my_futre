-- Half / full-book ready tests Pro hain (plans.php pricing table).
-- Purani seed files ne half book tests ko is_free=1 kar diya tha, is liye
-- Physics 9 Half Book samait har subject ka half test "Free" dikh raha tha
-- aur baghair Pro ke khul bhi raha tha (can_access_ready_test is_free dekhta hai).
-- Ye file mojooda database theek karti hai. Idempotent hai, dobara import safe.
-- Note: import ke baad admin kisi khaas half/full test ko Admin > Ready Tests
-- se dobara Free kar sakta hai; ye file dobara import karne se woh phir Pro ho jayega.
UPDATE ready_tests SET is_free = 0 WHERE category IN ('half', 'full') AND is_free = 1;
