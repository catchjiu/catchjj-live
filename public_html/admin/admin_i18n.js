/**
 * Catch JJ Admin — English / Chinese language toggle
 * Usage: include this file, add data-en="..." data-zh="..." to elements,
 * place a button with onclick="CatchI18n.toggle()" somewhere in the page.
 */
(function () {
    'use strict';

    var STORAGE_KEY = 'catchjj_admin_lang';

    /* ── Translation dictionary for common UI strings ── */
    var dict = {
        /* Navigation */
        'Dashboard':            '仪表盘',
        'Logout':               '退出登录',
        'Back':                 '返回',
        'Save':                 '保存',
        'Cancel':               '取消',
        'Delete':               '删除',
        'Edit':                 '编辑',
        'Add':                  '添加',
        'Search':               '搜索',
        'Filter':               '筛选',
        'Reset':                '重置',
        'Close':                '关闭',
        'Open':                 '打开',
        'View':                 '查看',
        'Manage':               '管理',
        'Submit':               '提交',
        'Update':               '更新',
        'Create':               '创建',
        'Export':               '导出',
        'Import':               '导入',
        'Confirm':              '确认',
        'Yes':                  '是',
        'No':                   '否',
        'Loading':              '加载中',
        'Actions':              '操作',
        'Status':               '状态',
        'Name':                 '姓名',
        'Email':                '邮箱',
        'Phone':                '电话',

        /* Member Management */
        'Member Directory':     '会员名单',
        'Manage Members':       '管理会员',
        'Add Member':           '添加会员',
        'Edit Member':          '编辑会员',
        'Delete Member':        '删除会员',
        'Member Type':          '会员类型',
        'Adult':                '成人',
        'Child':                '儿童',
        'Student':              '学生',
        'Belt Color':           '腰带颜色',
        'Belt':                 '腰带',
        'Payment Status':       '付款状态',
        'Paid':                 '已付',
        'Pending':              '待处理',
        'Overdue':              '逾期',
        'Expired':              '已到期',
        'Active':               '有效',
        'Inactive':             '无效',
        'members found':        '名会员',
        'All Members':          '全部会员',
        'Adults':               '成人',
        'Children':             '儿童',
        'Students':             '学生',
        'Staff':                '教练/管理员',
        'Parents':              '家长',

        /* Trial Members */
        'Trial Members':        '试训会员',
        'Trial Requests':       '试训申请',
        'Schedule Trial':       '安排试训',
        'Scheduled':            '已排期',
        'Completed':            '已完成',
        'Pending Trials':       '待处理试训',

        /* Payments */
        'Payments':             '付款',
        'Payment Management':   '付款管理',
        'Payment Calendar':     '付款日历',
        'Monthly Revenue':      '月收入',
        'Revenue':              '收入',
        'Amount':               '金额',
        'Date':                 '日期',
        'Due Date':             '截止日期',
        'Payment Date':         '付款日期',
        'Gym Finances':         '馆务财务',
        'Financial Overview':   '财务概览',
        'Manage Plans':         '管理套餐',
        'Membership Plans':     '会员套餐',
        'Plan Name':            '套餐名称',
        'Price':                '价格',
        'Duration':             '时长',
        'months':               '个月',
        'month':                '个月',

        /* Classes & Schedule */
        'Manage Classes':       '管理课程',
        'Weekly Schedule':      '每周课程表',
        'Full Schedule':        '完整课程表',
        'Class Attendance':     '课程出勤',
        'Attendance Stats':     '出勤统计',
        'Check-In System':      '签到系统',
        'Check-In':             '签到',
        'Class Name':           '课程名称',
        'Coach':                '教练',
        'Day':                  '星期',
        'Time':                 '时间',
        'Capacity':             '容量',
        'Bookings':             '预约',
        'Monday':               '周一',
        'Tuesday':              '周二',
        'Wednesday':            '周三',
        'Thursday':             '周四',
        'Friday':               '周五',
        'Saturday':             '周六',
        'Sunday':               '周日',
        'Today':                '今天',
        'This Week':            '本周',
        'This Month':           '本月',
        'Year Bookings':        '年度预约',

        /* Competitions */
        'Upcoming Events':      '即将赛事',
        'Upcoming Competitions':'即将到来的比赛',
        'Champions':            '冠军榜',
        'Manage Champions':     '管理冠军',
        'Competition':          '竞赛',
        'Competitions':         '竞赛',
        'Interested':           '感兴趣',
        'Not Interested':       '不感兴趣',
        'Event Name':           '赛事名称',
        'Event Date':           '赛事日期',
        'Location':             '地点',
        'Poster':               '海报',

        /* Content */
        'Site Content':         '网站内容',
        'Manage Content':       '管理内容',
        'Blog':                 '博客',
        'Manage Blog':          '管理博客',
        'Techniques':           '技术教程',
        'Manage Techniques':    '管理技术',
        'Events':               '活动',
        'Manage Events':        '管理活动',
        'Title':                '标题',
        'Content':              '内容',
        'Published':            '已发布',
        'Draft':                '草稿',
        'Author':               '作者',
        'Category':             '分类',
        'Tags':                 '标签',

        /* Family */
        'Family Linking':       '家庭关联',
        'Parent':               '家长',
        'Guardian':             '监护人',
        'Linked Children':      '已关联儿童',

        /* View As */
        'View As':              '以成员视角查看',

        /* Common labels */
        'First Name':           '名',
        'Last Name':            '姓',
        'Full Name':            '姓名',
        'Academy':              '道场',
        'Created':              '创建时间',
        'Last Updated':         '最后更新',
        'Notes':                '备注',
        'Description':          '描述',
        'Type':                 '类型',
        'Total':                '总计',
        'Count':                '数量',
        'Average':              '平均',
        'Details':              '详情',
        'History':              '历史',
        'Membership':           '会员资格',
        'Expiry':               '到期日',
        'Expires':              '到期',
        'Renewal':              '续费',
        'New':                  '新增',
        'All':                  '全部',
        'None':                 '无',
        'N/A':                  '不适用',
    };

    var currentLang = localStorage.getItem(STORAGE_KEY) || 'en';

    function applyLang(lang) {
        /* 1. Handle data-en / data-zh attributes */
        document.querySelectorAll('[data-en]').forEach(function (el) {
            el.textContent = lang === 'zh'
                ? el.getAttribute('data-zh')
                : el.getAttribute('data-en');
        });

        /* 2. Update all lang toggle buttons */
        document.querySelectorAll('.i18n-toggle-btn').forEach(function (btn) {
            btn.textContent = lang === 'zh' ? 'English' : '中文';
        });

        /* 3. Update title attributes marked for translation */
        document.querySelectorAll('[data-title-en]').forEach(function (el) {
            el.title = lang === 'zh'
                ? el.getAttribute('data-title-zh')
                : el.getAttribute('data-title-en');
        });

        currentLang = lang;
        localStorage.setItem(STORAGE_KEY, lang);
    }

    function toggle() {
        applyLang(currentLang === 'en' ? 'zh' : 'en');
    }

    /* Public API */
    window.CatchI18n = { toggle: toggle, apply: applyLang, dict: dict, current: function () { return currentLang; } };

    /* Auto-apply on DOM ready */
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { applyLang(currentLang); });
    } else {
        applyLang(currentLang);
    }
})();
