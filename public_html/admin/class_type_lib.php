<?php
/**
 * Class type helpers for admin (manage_classes). Kept in admin/ for reliable deploy.
 */

if (!function_exists('class_type_definitions')) {
    function class_type_definitions()
    {
        return [
            'bjj' => [
                'label' => 'BJJ',
                'label_en' => 'BJJ (Gi)',
                'label_zh' => '巴西柔術（道服）',
                'badge' => 'GI',
                'color' => '#4A90E2',
                'bg'    => 'rgba(74, 144, 226, 0.18)',
                'border'=> 'rgba(74, 144, 226, 0.45)',
            ],
            'no_gi' => [
                'label' => 'No-Gi',
                'label_en' => 'No-Gi',
                'label_zh' => '無道服',
                'badge' => 'NO-GI',
                'color' => '#9B51E0',
                'bg'    => 'rgba(155, 81, 224, 0.18)',
                'border'=> 'rgba(155, 81, 224, 0.45)',
            ],
            'judo' => [
                'label' => 'Judo',
                'label_en' => 'Judo',
                'label_zh' => '柔道',
                'badge' => 'JUDO',
                'color' => '#F2C94C',
                'bg'    => 'rgba(242, 201, 76, 0.18)',
                'border'=> 'rgba(242, 201, 76, 0.45)',
            ],
            'junior' => [
                'label' => 'Junior',
                'label_en' => 'Junior',
                'label_zh' => '青少年',
                'badge' => 'JR',
                'color' => '#6FCF97',
                'bg'    => 'rgba(111, 207, 151, 0.18)',
                'border'=> 'rgba(111, 207, 151, 0.45)',
            ],
            'youth' => [
                'label' => 'Youth',
                'label_en' => 'Youth',
                'label_zh' => '幼兒',
                'badge' => 'YTH',
                'color' => '#56CCF2',
                'bg'    => 'rgba(86, 204, 242, 0.18)',
                'border'=> 'rgba(86, 204, 242, 0.45)',
            ],
            'mixed' => [
                'label' => 'Mixed',
                'label_en' => 'Mixed (all ages)',
                'label_zh' => '混合年齡（全齡）',
                'badge' => 'MIX',
                'color' => '#F2994A',
                'bg'    => 'rgba(242, 153, 74, 0.18)',
                'border'=> 'rgba(242, 153, 74, 0.45)',
            ],
        ];
    }
}

if (!function_exists('class_type_allowed')) {
    function class_type_allowed()
    {
        return array_keys(class_type_definitions());
    }
}

if (!function_exists('class_type_normalize')) {
    function class_type_normalize($type)
    {
        $type = strtolower(trim((string) $type));
        return in_array($type, class_type_allowed(), true) ? $type : 'bjj';
    }
}

if (!function_exists('class_type_meta')) {
    function class_type_meta($type)
    {
        $defs = class_type_definitions();
        $key = class_type_normalize($type);
        return $defs[$key];
    }
}

if (!function_exists('classes_table_has_class_type')) {
    function classes_table_has_class_type($link)
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }
        $res = mysqli_query($link, "SHOW COLUMNS FROM classes LIKE 'class_type'");
        $cache = ($res && mysqli_num_rows($res) > 0);
        if ($res) {
            mysqli_free_result($res);
        }
        return $cache;
    }
}

/** Grapplers program track (age band for landing pages) — labels include ages. */
if (!function_exists('admin_grapplers_program_options')) {
    function admin_grapplers_program_options()
    {
        return [
            'youth' => [
                'label_en' => 'Youth (5–8)',
                'label_zh' => '幼兒（5–8 歲）',
                'ages_en' => '5–8',
                'ages_zh' => '5–8 歲',
            ],
            'junior' => [
                'label_en' => 'Junior (9–15)',
                'label_zh' => '青少年（9–15 歲）',
                'ages_en' => '9–15',
                'ages_zh' => '9–15 歲',
            ],
            'mixed' => [
                'label_en' => 'Mixed (5–15)',
                'label_zh' => '混合（5–15 歲）',
                'ages_en' => '5–15',
                'ages_zh' => '5–15 歲',
            ],
            'adult' => [
                'label_en' => 'Adult (16+)',
                'label_zh' => '成人（16+）',
                'ages_en' => '16+',
                'ages_zh' => '16+',
            ],
        ];
    }
}

if (!function_exists('classes_table_has_is_comp')) {
    function classes_table_has_is_comp($link, $refresh = false)
    {
        static $cache = null;
        if ($refresh) {
            $cache = null;
        }
        if ($cache !== null) {
            return $cache;
        }
        $res = mysqli_query($link, "SHOW COLUMNS FROM classes LIKE 'is_comp'");
        $cache = ($res && mysqli_num_rows($res) > 0);
        if ($res) {
            mysqli_free_result($res);
        }
        return $cache;
    }
}

if (!function_exists('classes_table_ensure_is_comp')) {
    function classes_table_ensure_is_comp($link)
    {
        if (classes_table_has_is_comp($link)) {
            return true;
        }
        $ok = mysqli_query(
            $link,
            "ALTER TABLE classes ADD COLUMN is_comp TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Competition team class'"
        );
        if ($ok) {
            classes_table_has_is_comp($link, true);
        }
        return classes_table_has_is_comp($link);
    }
}

if (!function_exists('class_is_comp')) {
    function class_is_comp($link, $classId)
    {
        if (!classes_table_ensure_is_comp($link)) {
            return false;
        }
        $stmt = mysqli_prepare($link, 'SELECT is_comp FROM classes WHERE id = ? LIMIT 1');
        if (!$stmt) {
            return false;
        }
        $id = (int) $classId;
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);
        return $row && (int) $row['is_comp'] === 1;
    }
}

if (!function_exists('admin_class_type_option_label')) {
    function admin_class_type_option_label($typeKey, $lang = 'en')
    {
        $def = class_type_definitions()[class_type_normalize($typeKey)] ?? class_type_definitions()['bjj'];
        if ($lang === 'zh') {
            return $def['label_zh'] ?? $def['label'];
        }
        return $def['label_en'] ?? $def['label'];
    }
}
