<?php
// Populate tournament matches with running order data
require_once '../db_config.php';

try {
    
    // Clear existing matches
    $pdo->exec("DELETE FROM tournament_matches");
    
    // Match data array
    $matches = [
        // Match 1-10
        [1, '11:00:00', 'kid2-light-feather-male', 'KID 2 - LIGHT FEATHER - Male', 'Best of 3 Series', 'Game Lin', 'Ian Yang', 2],
        [2, '11:02:00', 'kid2-light-feather-female', 'KID 2 - LIGHT FEATHER - Female', 'Best of 3 Series', 'Emma Huang', 'YuShi Tsai', 2],
        [3, '11:04:00', 'kid2-feather-male', 'KID 2 - FEATHER - Male', 'Play-in Match', 'Felix Wu', 'Louie Lee', 2],
        [4, '11:06:00', 'kid2-feather-female', 'KID 2 - FEATHER - Female', 'Round Robin', 'Jia Chen', 'Sol Cristina Li', 2],
        [5, '11:08:00', 'kid3-rooster-female', 'KID 3 - ROOSTER - Female', 'Best of 3 Series', 'Melody Lin', 'Jin Yang', 3],
        [6, '11:11:00', 'kid3-light-feather-female', 'KID 3 - LIGHT FEATHER - Female', 'Round Robin', 'Zosia Kuo', 'Julia Lai', 3],
        [7, '11:14:00', 'kid2-light-feather-male', 'KID 2 - LIGHT FEATHER - Male', 'Best of 3 Series', 'Game Lin', 'Ian Yang', 2],
        [8, '11:16:00', 'kid3-feather-male', 'KID 3 - FEATHER - Male', 'Quarter-Final', 'Isaac CHO', '宇松 Eason 吳 Wu', 3],
        [9, '11:19:00', 'kid2-light-feather-female', 'KID 2 - LIGHT FEATHER - Female', 'Best of 3 Series', 'Emma Huang', 'YuShi Tsai', 2],
        [10, '11:21:00', 'kid3-feather-grey-male', 'KID 3 - FEATHER - Grey - Male', 'Round Robin', 'SAKUTARO MIZUGUCHI', 'Uriel Velasco Wu', 3],
        
        // Match 11-20
        [11, '11:24:00', 'kid2-feather-male', 'KID 2 - FEATHER - Male', 'Semi-Final', 'Ray Chen', '(Winner of Match 3)', 2],
        [12, '11:26:00', 'kid3-rooster-female', 'KID 3 - ROOSTER - Female', 'Best of 3 Series', 'Melody Lin', 'Jin Yang', 3],
        [13, '11:29:00', 'kid2-feather-female', 'KID 2 - FEATHER - Female', 'Round Robin', 'Sol Cristina Li', 'Nina Liu', 2],
        [14, '11:31:00', 'kid3-feather-male', 'KID 3 - FEATHER - Male', 'Quarter-Final', 'Tao Lin', 'Bryan Zhuāng', 3],
        [15, '11:34:00', 'kid3-light-female', 'KID 3 - LIGHT - Female', 'Best of 3 Series', 'Rania Bosch', 'Rose Kelley', 3],
        [16, '11:37:00', 'kid3-light-feather-female', 'KID 3 - LIGHT FEATHER - Female', 'Round Robin', 'Julia Lai', 'Emma Liu', 3],
        [17, '11:40:00', 'kid2-feather-male', 'KID 2 - FEATHER - Male', 'Semi-Final', 'Yi Chen', 'Ricky 黃', 2],
        [18, '11:42:00', 'kid3-feather-grey-male', 'KID 3 - FEATHER - Grey - Male', 'Round Robin', 'Uriel Velasco Wu', 'Ling Kai Wang', 3],
        [19, '11:45:00', 'kid4-rooster-grey-female', 'KID 4 - ROOSTER - Grey - Female', 'Round Robin', 'Maja Maja', 'Keeva Pittman', 4],
        [20, '11:49:00', 'kid3-feather-male', 'KID 3 - FEATHER - Male', 'Quarter-Final', 'Eero Burgos', 'Howard Wang', 3],
        
        // Match 21-30
        [21, '11:52:00', 'kid4-light-feather-female', 'KID 4 - LIGHT FEATHER - White - Female', 'Best of 3 Series', 'Astrid Huang', 'Jojo Tsai', 4],
        [22, '11:56:00', 'kid2-feather-female', 'KID 2 - FEATHER - Female', 'Round Robin', 'Jia Chen', 'Nina Liu', 2],
        [23, '11:58:00', 'kid3-light-female', 'KID 3 - LIGHT - Female', 'Best of 3 Series', 'Rania Bosch', 'Rose Kelley', 3],
        [24, '12:01:00', 'kid4-light-feather-grey-male', 'KID 4 - LIGHT FEATHER - Grey - Male', 'Best of 3 Series', 'Skyler Bunt', 'Nolan Lavoy', 4],
        [25, '12:05:00', 'kid3-light-feather-female', 'KID 3 - LIGHT FEATHER - Female', 'Round Robin', 'Zosia Kuo', 'Emma Liu', 3],
        [26, '12:08:00', 'kid2-light-feather-male', 'KID 2 - LIGHT FEATHER - Male', 'Best of 3 Series', 'Game Lin', 'Ian Yang', 2],
        [27, '12:10:00', 'kid3-feather-grey-male', 'KID 3 - FEATHER - Grey - Male', 'Round Robin', 'SAKUTARO MIZUGUCHI', 'Ling Kai Wang', 3],
        [28, '12:13:00', 'kid3-feather-male', 'KID 3 - FEATHER - Male', 'Semi-Final', 'Victor Liu', '(Winner of Match 20)', 3],
        [29, '12:16:00', 'kid4-feather-female', 'KID 4 - FEATHER - White - Female', 'Best of 3 Series', 'Ariel Liu', 'Beverly Ma', 4],
        [30, '12:20:00', 'kid2-light-feather-female', 'KID 2 - LIGHT FEATHER - Female', 'Best of 3 Series', 'Emma Huang', 'YuShi Tsai', 2],
        
        // Match 31-40
        [31, '12:22:00', 'kid4-rooster-grey-female', 'KID 4 - ROOSTER - Grey - Female', 'Round Robin', 'Keeva Pittman', 'Linda Yu', 4],
        [32, '12:26:00', 'kid3-feather-male', 'KID 3 - FEATHER - Male', 'Semi-Final', '(Winner of Match 8)', '(Winner of Match 14)', 3],
        [33, '12:29:00', 'kid4-light-feather-female', 'KID 4 - LIGHT FEATHER - White - Female', 'Best of 3 Series', 'Astrid Huang', 'Jojo Tsai', 4],
        [34, '12:33:00', 'kid3-rooster-female', 'KID 3 - ROOSTER - Female', 'Best of 3 Series', 'Melody Lin', 'Jin Yang', 3],
        [35, '12:36:00', 'kid4-light-grey-male', 'KID 4 - LIGHT - Grey - Male', 'Round Robin', 'Even Buckley', 'Jacob Narimatsu Lennon', 4],
        [36, '12:40:00', 'kid2-feather-male', 'KID 2 - FEATHER - Male', 'Bronze Medal', '(Loser of SF1)', '(Loser of SF2)', 2],
        [37, '12:42:00', 'kid4-light-feather-grey-male', 'KID 4 - LIGHT FEATHER - Grey - Male', 'Best of 3 Series', 'Skyler Bunt', 'Nolan Lavoy', 4],
        [38, '12:46:00', 'kid4-light-grey-female', 'KID 4 - LIGHT - Grey - Female', 'Best of 3 Series', 'Tess Ku', 'Melody Wen', 4],
        [39, '12:50:00', 'kid3-light-female', 'KID 3 - LIGHT - Female', 'Best of 3 Series', 'Rania Bosch', 'Rose Kelley', 3],
        [40, '12:53:00', 'kid5-light-feather-female', 'KID 5 - LIGHT FEATHER - White - Female', 'Best of 3 Series', 'Bella Lai', 'Jocelyn Shen', 4],
        
        // Match 41-50
        [41, '12:57:00', 'kid4-feather-female', 'KID 4 - FEATHER - White - Female', 'Best of 3 Series', 'Ariel Liu', 'Beverly Ma', 4],
        [42, '13:01:00', 'kid4-rooster-grey-female', 'KID 4 - ROOSTER - Grey - Female', 'Round Robin', 'Maja Maja', 'Linda Yu', 4],
        [43, '13:05:00', 'kid5-feather-grey-male', 'KID 5 - FEATHER - Grey - Male', 'Play-in Match', 'Mae Kelley', 'Wolfgang Karloff Semande', 4],
        [44, '13:09:00', 'kid3-feather-male', 'KID 3 - FEATHER - Male', 'Bronze Medal', '(Loser of SF1)', '(Loser of SF2)', 3],
        [45, '13:12:00', 'kid4-light-grey-male', 'KID 4 - LIGHT - Grey - Male', 'Round Robin', 'Jacob Narimatsu Lennon', '靖希Lion 羅', 4],
        [46, '13:16:00', 'kid2-feather-male', 'KID 2 - FEATHER - Male', 'Final', '(Winner of Match 11)', '(Winner of Match 17)', 2],
        [47, '13:18:00', 'kid5-feather-grey-female', 'KID 5 - FEATHER - Grey - Female', 'Best of 3 Series', 'Elise Hsu', 'Eris Autumn Semande', 4],
        [48, '13:22:00', 'kid4-light-feather-female', 'KID 4 - LIGHT FEATHER - White - Female', 'Best of 3 Series', 'Astrid Huang', 'Jojo Tsai', 4],
        [49, '13:26:00', 'kid5-middle-female', 'KID 5 - MIDDLE - White - Female', 'Best of 3 Series', 'Eirian Burgos', 'Marín Kelley', 4],
        [50, '13:30:00', 'kid4-light-feather-grey-male', 'KID 4 - LIGHT FEATHER - Grey - Male', 'Best of 3 Series', 'Skyler Bunt', 'Nolan Lavoy', 4],
        
        // Match 51-60
        [51, '13:34:00', 'kid5-middle-grey-male', 'KID 5 - MIDDLE - Grey - Male', 'Semi-Final', 'Elijah Bunt', 'Oscar Wen', 4],
        [52, '13:38:00', 'kid4-light-grey-female', 'KID 4 - LIGHT - Grey - Female', 'Best of 3 Series', 'Tess Ku', 'Melody Wen', 4],
        [53, '13:42:00', 'kid5-feather-grey-male', 'KID 5 - FEATHER - Grey - Male', 'Semi-Final', 'Yu -Chen Li', '(Winner of Match 43)', 4],
        [54, '13:46:00', 'kid4-light-grey-male', 'KID 4 - LIGHT - Grey - Male', 'Round Robin', 'Even Buckley', '靖希Lion 羅', 4],
        [55, '13:50:00', 'kid5-light-feather-female', 'KID 5 - LIGHT FEATHER - White - Female', 'Best of 3 Series', 'Bella Lai', 'Jocelyn Shen', 4],
        [56, '13:54:00', 'kid6-feather-grey-female', 'KID 6 - FEATHER - Grey - Female', 'Best of 3 Series', 'Maia Walker-Chen', 'Roxie Weng', 5],
        [57, '13:59:00', 'kid3-feather-male', 'KID 3 - FEATHER - Male', 'Final', '(Winner of Match 28)', '(Winner of Match 32)', 3],
        [58, '14:02:00', 'kid5-middle-grey-male', 'KID 5 - MIDDLE - Grey - Male', 'Semi-Final', 'Adrian Lavoy', 'Charlie Walker-Chen', 4],
        [59, '14:06:00', 'kid4-feather-female', 'KID 4 - FEATHER - White - Female', 'Best of 3 Series', 'Ariel Liu', 'Beverly Ma', 4],
        [60, '14:10:00', 'juvenile-feather-female', 'JUVENILE - FEATHER - White - Female', 'Best of 3 Series', '佳玟 郭', '思妤 陳', 5],
        
        // Match 61-70
        [61, '14:15:00', 'kid5-feather-grey-male', 'KID 5 - FEATHER - Grey - Male', 'Semi-Final', 'Neptune Kipper', 'Alistair Lawrence', 4],
        [62, '14:19:00', 'kid5-feather-grey-female', 'KID 5 - FEATHER - Grey - Female', 'Best of 3 Series', 'Elise Hsu', 'Eris Autumn Semande', 4],
        [63, '14:23:00', 'adult-rooster-male', 'ADULT - ROOSTER - White - Male', 'Best of 3 Series', '建正 張簡', '博堯 詹', 5],
        [64, '14:28:00', 'kid5-middle-female', 'KID 5 - MIDDLE - White - Female', 'Best of 3 Series', 'Eirian Burgos', 'Marín Kelley', 4],
        [65, '14:33:00', 'adult-light-feather-male', 'ADULT - LIGHT FEATHER - White - Male', 'Best of 3 Series', '彥碩 陳', '黃丞佑 黃', 5],
        [66, '14:37:00', 'kid4-light-grey-female', 'KID 4 - LIGHT - Grey - Female', 'Best of 3 Series', 'Tess Ku', 'Melody Wen', 4],
        [67, '14:41:00', 'adult-feather-male', 'ADULT - FEATHER - White - Male', 'Play-in Match', '宗琦 陳', '鼎絨 黃', 5],
        [68, '14:46:00', 'kid5-light-feather-female', 'KID 5 - LIGHT FEATHER - White - Female', 'Best of 3 Series', 'Bella Lai', 'Jocelyn Shen', 4],
        [69, '14:50:00', 'kid5-middle-grey-male', 'KID 5 - MIDDLE - Grey - Male', 'Bronze Medal', '(Loser of SF1)', '(Loser of SF2)', 4],
        [70, '14:54:00', 'adult-middle-male', 'ADULT - MIDDLE - White - Male', 'Round Robin', 'Ian Chan', 'Yu-Chen Liu', 5],
        
        // Match 71-80
        [71, '14:59:00', 'kid6-feather-grey-female', 'KID 6 - FEATHER - Grey - Female', 'Best of 3 Series', 'Maia Walker-Chen', 'Roxie Weng', 5],
        [72, '15:04:00', 'master30-middle-male', 'MASTER 30 - MIDDLE - White - Male', 'Best of 3 Series', '廣義 Brody', '冠廷 劉', 5],
        [73, '15:09:00', 'kid5-feather-grey-male', 'KID 5 - FEATHER - Grey - Male', 'Bronze Medal', '(Loser of SF1)', '(Loser of SF2)', 4],
        [74, '15:13:00', 'juvenile-feather-female', 'JUVENILE - FEATHER - White - Female', 'Best of 3 Series', '佳玟 郭', '思妤 陳', 5],
        [75, '15:18:00', 'master36-light-male', 'MASTER 36 - LIGHT - Blue - Male', 'Best of 3 Series', 'Philip Ma', '啟修 洪', 5],
        [76, '15:23:00', 'kid5-feather-grey-female', 'KID 5 - FEATHER - Grey - Female', 'Best of 3 Series', 'Elise Hsu', 'Eris Autumn Semande', 4],
        [77, '15:27:00', 'adult-feather-male', 'ADULT - FEATHER - White - Male', 'Semi-Final', 'Monk Ho', '(Winner of Match 67)', 5],
        [78, '15:32:00', 'adult-rooster-male', 'ADULT - ROOSTER - White - Male', 'Best of 3 Series', '建正 張簡', '博堯 詹', 5],
        [79, '15:37:00', 'kid5-middle-female', 'KID 5 - MIDDLE - White - Female', 'Best of 3 Series', 'Eirian Burgos', 'Marín Kelley', 4],
        [80, '15:42:00', 'adult-light-feather-male', 'ADULT - LIGHT FEATHER - White - Male', 'Best of 3 Series', '彥碩 陳', '黃丞佑 黃', 5],
        
        // Match 81-95
        [81, '15:46:00', 'adult-feather-male', 'ADULT - FEATHER - White - Male', 'Semi-Final', 'Loren Li', 'Brian Liu', 5],
        [82, '15:51:00', 'kid5-middle-grey-male', 'KID 5 - MIDDLE - Grey - Male', 'Final', '(Winner of Match 51)', '(Winner of Match 58)', 4],
        [83, '15:55:00', 'adult-middle-male', 'ADULT - MIDDLE - White - Male', 'Round Robin', 'Yu-Chen Liu', '陳 登宜', 5],
        [84, '16:00:00', 'master30-middle-male', 'MASTER 30 - MIDDLE - White - Male', 'Best of 3 Series', '廣義 Brody', '冠廷 劉', 5],
        [85, '16:05:00', 'kid6-feather-grey-female', 'KID 6 - FEATHER - Grey - Female', 'Best of 3 Series', 'Maia Walker-Chen', 'Roxie Weng', 5],
        [86, '16:10:00', 'kid5-feather-grey-male', 'KID 5 - FEATHER - Grey - Male', 'Final', '(Winner of Match 53)', '(Winner of Match 61)', 4],
        [87, '16:14:00', 'master36-light-male', 'MASTER 36 - LIGHT - Blue - Male', 'Best of 3 Series', 'Philip Ma', '啟修 洪', 5],
        [88, '16:19:00', 'juvenile-feather-female', 'JUVENILE - FEATHER - White - Female', 'Best of 3 Series', '佳玟 郭', '思妤 陳', 5],
        [89, '16:24:00', 'adult-middle-male', 'ADULT - MIDDLE - White - Male', 'Round Robin', 'Ian Chan', '陳 登宜', 5],
        [90, '16:29:00', 'adult-rooster-male', 'ADULT - ROOSTER - White - Male', 'Best of 3 Series', '建正 張簡', '博堯 詹', 5],
        [91, '16:34:00', 'adult-feather-male', 'ADULT - FEATHER - White - Male', 'Bronze Medal', '(Loser of SF1)', '(Loser of SF2)', 5],
        [92, '16:39:00', 'adult-light-feather-male', 'ADULT - LIGHT FEATHER - White - Male', 'Best of 3 Series', '彥碩 陳', '黃丞佑 黃', 5],
        [93, '16:44:00', 'master30-middle-male', 'MASTER 30 - MIDDLE - White - Male', 'Best of 3 Series', '廣義 Brody', '冠廷 劉', 5],
        [94, '16:49:00', 'master36-light-male', 'MASTER 36 - LIGHT - Blue - Male', 'Best of 3 Series', 'Philip Ma', '啟修 洪', 5],
        [95, '16:54:00', 'adult-feather-male', 'ADULT - FEATHER - White - Male', 'Final', '(Winner of Match 77)', '(Winner of Match 81)', 5]
    ];
    
    // Prepare insert statement
    $stmt = $pdo->prepare("
        INSERT INTO tournament_matches 
        (match_number, start_time, division_id, division_name, round_type, competitor1, competitor2, duration_minutes) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    // Insert all matches
    foreach ($matches as $match) {
        $stmt->execute($match);
    }
    
    echo "Successfully populated " . count($matches) . " tournament matches.\n";
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
