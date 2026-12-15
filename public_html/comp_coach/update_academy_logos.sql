-- Update academies table with logo URLs
-- This script updates the academies table with the existing logo files

UPDATE academies SET logo_url = 'uploads/academy_logos/catch_jiu_jitsu_logo.png' WHERE name = 'Catch Jiu Jitsu';
UPDATE academies SET logo_url = 'uploads/academy_logos/catch_jiu_jitsu_-_tainan_logo.png' WHERE name = 'Catch Jiu Jitsu - Tainan';
UPDATE academies SET logo_url = 'uploads/academy_logos/northside_bjj_logo.jpg' WHERE name = 'Northside BJJ';
UPDATE academies SET logo_url = 'uploads/academy_logos/ninja_brother_bjj_logo.jpg' WHERE name = 'Ninja Brother BJJ';
UPDATE academies SET logo_url = 'uploads/academy_logos/tornado_bjj_logo.jpg' WHERE name = 'Tornado BJJ';
UPDATE academies SET logo_url = 'uploads/academy_logos/taiwan_bjj_-_linkou_logo.jpg' WHERE name = 'Taiwan BJJ - Linkou';
UPDATE academies SET logo_url = 'uploads/academy_logos/taiwan_bjj_-_taipei_logo.jpg' WHERE name = 'Taiwan BJJ - Taipei';
UPDATE academies SET logo_url = 'uploads/academy_logos/taiwan_bjj_-_zhongzheng_logo.jpg' WHERE name = 'Taiwan BJJ - Zhongzheng';
UPDATE academies SET logo_url = 'uploads/academy_logos/the_bears_den_logo.jpg' WHERE name = 'The Bears Den';

-- Verify the updates
SELECT id, name, logo_url FROM academies ORDER BY name;
