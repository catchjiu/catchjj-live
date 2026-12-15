// Complete competition data for all divisions
const competitionData = {
    // Kid 2 Divisions
    'kid2-light-feather-male': {
        title: 'Kid 2 - Light Feather Male',
        weight: '~22.7kg',
        belt: 'White',
        gender: 'Male',
        format: 'Best of 3 Series',
        competitors: 2,
        matches: [
            {
                round: 'Final',
                match1: { competitor1: 'Game Lin', competitor2: 'Ian Yang', winner: null }
            }
        ]
    },
    'kid2-light-feather-female': {
        title: 'Kid 2 - Light Feather Female',
        weight: '~22.7kg',
        belt: 'White',
        gender: 'Female',
        format: 'Best of 3 Series',
        competitors: 2,
        matches: [
            {
                round: 'Final',
                match1: { competitor1: 'Emma Huang', competitor2: 'YuShi Tsai', winner: null }
            }
        ]
    },
    'kid2-feather-male': {
        title: 'Kid 2 - Feather Male',
        weight: '~27.2kg',
        belt: 'White',
        gender: 'Male',
        format: 'Elimination Bracket',
        competitors: 5,
        matches: [
            {
                round: 'Play-in Match',
                match1: { competitor1: 'Felix Wu', competitor2: 'Louie Lee', winner: null }
            },
            {
                round: 'Semi-Final 1',
                match1: { competitor1: 'Ray Chen', competitor2: 'Winner of Play-in', winner: null }
            },
            {
                round: 'Semi-Final 2',
                match1: { competitor1: 'Yi Chen', competitor2: 'Ricky 黃', winner: null }
            },
            {
                round: 'Bronze Medal Match',
                match1: { competitor1: 'Loser of SF1', competitor2: 'Loser of SF2', winner: null }
            },
            {
                round: 'Final',
                match1: { competitor1: 'Winner of SF1', competitor2: 'Winner of SF2', winner: null }
            }
        ]
    },
    'kid2-feather-female': {
        title: 'Kid 2 - Feather Female',
        weight: '~27.2kg',
        belt: 'White',
        gender: 'Female',
        format: 'Round Robin',
        competitors: 3,
        matches: [
            {
                round: 'Round 1',
                match1: { competitor1: 'Jia Chen', competitor2: 'Sol Cristina Li', winner: null }
            },
            {
                round: 'Round 2',
                match1: { competitor1: 'Sol Cristina Li', competitor2: 'Nina Liu', winner: null }
            },
            {
                round: 'Round 3',
                match1: { competitor1: 'Jia Chen', competitor2: 'Nina Liu', winner: null }
            }
        ]
    },

    // Kid 3 Divisions
    'kid3-rooster-female': {
        title: 'Kid 3 - Rooster Female',
        weight: '~22.7kg',
        belt: 'White',
        gender: 'Female',
        format: 'Best of 3 Series',
        competitors: 2,
        matches: [
            {
                round: 'Final',
                match1: { competitor1: 'Melody Lin', competitor2: 'Jin Yang', winner: null }
            }
        ]
    },
    'kid3-light-feather-female': {
        title: 'Kid 3 - Light Feather Female',
        weight: '~27.2kg',
        belt: 'White',
        gender: 'Female',
        format: 'Round Robin',
        competitors: 3,
        matches: [
            {
                round: 'Round 1',
                match1: { competitor1: 'Zosia Kuo', competitor2: 'Julia Lai', winner: null }
            },
            {
                round: 'Round 2',
                match1: { competitor1: 'Julia Lai', competitor2: 'Emma Liu', winner: null }
            },
            {
                round: 'Round 3',
                match1: { competitor1: 'Zosia Kuo', competitor2: 'Emma Liu', winner: null }
            }
        ]
    },
    'kid3-feather-male': {
        title: 'Kid 3 - Feather Male',
        weight: '~31.8kg',
        belt: 'White',
        gender: 'Male',
        format: 'Elimination Bracket',
        competitors: 7,
        matches: [
            {
                round: 'Quarter-Final 1',
                match1: { competitor1: 'Isaac CHO', competitor2: '宇松 Eason 吳 Wu', winner: null }
            },
            {
                round: 'Quarter-Final 2',
                match1: { competitor1: 'Tao Lin', competitor2: 'Bryan Zhuāng', winner: null }
            },
            {
                round: 'Quarter-Final 3',
                match1: { competitor1: 'Eero Burgos', competitor2: 'Howard Wang', winner: null }
            },
            {
                round: 'Bye',
                match1: { competitor1: 'Victor Liu', competitor2: 'Bye', winner: 'Victor Liu' }
            },
            {
                round: 'Semi-Final 1',
                match1: { competitor1: 'Victor Liu', competitor2: 'Winner of QF3', winner: null }
            },
            {
                round: 'Semi-Final 2',
                match1: { competitor1: 'Winner of QF1', competitor2: 'Winner of QF2', winner: null }
            },
            {
                round: 'Bronze Medal Match',
                match1: { competitor1: 'Loser of SF1', competitor2: 'Loser of SF2', winner: null }
            },
            {
                round: 'Final',
                match1: { competitor1: 'Winner of SF1', competitor2: 'Winner of SF2', winner: null }
            }
        ]
    },
    'kid3-feather-grey-male': {
        title: 'Kid 3 - Feather Grey Male',
        weight: '~31.8kg',
        belt: 'Grey',
        gender: 'Male',
        format: 'Round Robin',
        competitors: 3,
        matches: [
            {
                round: 'Round 1',
                match1: { competitor1: 'SAKUTARO MIZUGUCHI', competitor2: 'Uriel Velasco Wu', winner: null }
            },
            {
                round: 'Round 2',
                match1: { competitor1: 'Uriel Velasco Wu', competitor2: 'Ling Kai Wang', winner: null }
            },
            {
                round: 'Round 3',
                match1: { competitor1: 'SAKUTARO MIZUGUCHI', competitor2: 'Ling Kai Wang', winner: null }
            }
        ]
    },
    'kid3-light-female': {
        title: 'Kid 3 - Light Female',
        weight: '~36.3kg',
        belt: 'White',
        gender: 'Female',
        format: 'Best of 3 Series',
        competitors: 2,
        matches: [
            {
                round: 'Final',
                match1: { competitor1: 'Rania Bosch', competitor2: 'Rose Kelley', winner: null }
            }
        ]
    },

    // Kid 4 Divisions
    'kid4-rooster-grey-female': {
        title: 'Kid 4 - Rooster Grey Female',
        weight: '~27.2kg',
        belt: 'Grey',
        gender: 'Female',
        format: 'Round Robin',
        competitors: 3,
        matches: [
            {
                round: 'Round 1',
                match1: { competitor1: 'Maja Maja', competitor2: 'Keeva Pittman', winner: null }
            },
            {
                round: 'Round 2',
                match1: { competitor1: 'Keeva Pittman', competitor2: 'Linda Yu', winner: null }
            },
            {
                round: 'Round 3',
                match1: { competitor1: 'Maja Maja', competitor2: 'Linda Yu', winner: null }
            }
        ]
    },
    'kid4-light-feather-female': {
        title: 'Kid 4 - Light Feather Female',
        weight: '~31.8kg',
        belt: 'White',
        gender: 'Female',
        format: 'Best of 3 Series',
        competitors: 2,
        matches: [
            {
                round: 'Final',
                match1: { competitor1: 'Astrid Huang', competitor2: 'Jojo Tsai', winner: null }
            }
        ]
    },
    'kid4-light-feather-grey-male': {
        title: 'Kid 4 - Light Feather Grey Male',
        weight: '~31.8kg',
        belt: 'Grey',
        gender: 'Male',
        format: 'Best of 3 Series',
        competitors: 2,
        matches: [
            {
                round: 'Final',
                match1: { competitor1: 'Skyler Bunt', competitor2: 'Nolan Lavoy', winner: null }
            }
        ]
    },
    'kid4-feather-female': {
        title: 'Kid 4 - Feather Female',
        weight: '~36.3kg',
        belt: 'White',
        gender: 'Female',
        format: 'Best of 3 Series',
        competitors: 2,
        matches: [
            {
                round: 'Final',
                match1: { competitor1: 'Ariel Liu', competitor2: 'Beverly Ma', winner: null }
            }
        ]
    },
    'kid4-light-grey-male': {
        title: 'Kid 4 - Light Grey Male',
        weight: '~40.8kg',
        belt: 'Grey',
        gender: 'Male',
        format: 'Round Robin',
        competitors: 3,
        matches: [
            {
                round: 'Round 1',
                match1: { competitor1: 'Even Buckley', competitor2: 'Jacob Narimatsu Lennon', winner: null }
            },
            {
                round: 'Round 2',
                match1: { competitor1: 'Jacob Narimatsu Lennon', competitor2: '靖希Lion 羅', winner: null }
            },
            {
                round: 'Round 3',
                match1: { competitor1: 'Even Buckley', competitor2: '靖希Lion 羅', winner: null }
            }
        ]
    },
    'kid4-light-grey-female': {
        title: 'Kid 4 - Light Grey Female',
        weight: '~40.8kg',
        belt: 'Grey',
        gender: 'Female',
        format: 'Best of 3 Series',
        competitors: 2,
        matches: [
            {
                round: 'Final',
                match1: { competitor1: 'Tess Ku', competitor2: 'Melody Wen', winner: null }
            }
        ]
    },

    // Kid 5 Divisions
    'kid5-light-feather-female': {
        title: 'Kid 5 - Light Feather Female',
        weight: '~37.6kg',
        belt: 'White',
        gender: 'Female',
        format: 'Best of 3 Series',
        competitors: 2,
        matches: [
            {
                round: 'Final',
                match1: { competitor1: 'Bella Lai', competitor2: 'Jocelyn Shen', winner: null }
            }
        ]
    },
    'kid5-feather-grey-male': {
        title: 'Kid 5 - Feather Grey Male',
        weight: '~44.0kg',
        belt: 'Grey',
        gender: 'Male',
        format: 'Elimination Bracket',
        competitors: 5,
        matches: [
            {
                round: 'Play-in Match',
                match1: { competitor1: 'Mae Kelley', competitor2: 'Wolfgang Karloff Semande', winner: null }
            },
            {
                round: 'Semi-Final 1',
                match1: { competitor1: 'Yu -Chen Li', competitor2: 'Winner of Play-in', winner: null }
            },
            {
                round: 'Semi-Final 2',
                match1: { competitor1: 'Neptune Kipper', competitor2: 'Alistair Lawrence', winner: null }
            },
            {
                round: 'Bronze Medal Match',
                match1: { competitor1: 'Loser of SF1', competitor2: 'Loser of SF2', winner: null }
            },
            {
                round: 'Final',
                match1: { competitor1: 'Winner of SF1', competitor2: 'Winner of SF2', winner: null }
            }
        ]
    },
    'kid5-feather-grey-female': {
        title: 'Kid 5 - Feather Grey Female',
        weight: '~44.0kg',
        belt: 'Grey',
        gender: 'Female',
        format: 'Best of 3 Series',
        competitors: 2,
        matches: [
            {
                round: 'Final',
                match1: { competitor1: 'Elise Hsu', competitor2: 'Eris Autumn Semande', winner: null }
            }
        ]
    },
    'kid5-middle-female': {
        title: 'Kid 5 - Middle Female',
        weight: '~56.7kg',
        belt: 'White',
        gender: 'Female',
        format: 'Best of 3 Series',
        competitors: 2,
        matches: [
            {
                round: 'Final',
                match1: { competitor1: 'Eirian Burgos', competitor2: 'Marín Kelley', winner: null }
            }
        ]
    },
    'kid5-middle-grey-male': {
        title: 'Kid 5 - Middle Grey Male',
        weight: '~56.7kg',
        belt: 'Grey',
        gender: 'Male',
        format: 'Elimination Bracket',
        competitors: 4,
        matches: [
            {
                round: 'Semi-Final 1',
                match1: { competitor1: 'Elijah Bunt', competitor2: 'Oscar Wen', winner: null }
            },
            {
                round: 'Semi-Final 2',
                match1: { competitor1: 'Adrian Lavoy', competitor2: 'Charlie Walker-Chen', winner: null }
            },
            {
                round: 'Bronze Medal Match',
                match1: { competitor1: 'Loser of SF1', competitor2: 'Loser of SF2', winner: null }
            },
            {
                round: 'Final',
                match1: { competitor1: 'Winner of SF1', competitor2: 'Winner of SF2', winner: null }
            }
        ]
    },

    // Kid 6 & Juvenile Divisions
    'kid6-feather-grey-female': {
        title: 'Kid 6 - Feather Grey Female',
        weight: '~57.2kg',
        belt: 'Grey',
        gender: 'Female',
        format: 'Best of 3 Series',
        competitors: 2,
        matches: [
            {
                round: 'Final',
                match1: { competitor1: 'Maia Walker-Chen', competitor2: 'Roxie Weng', winner: null }
            }
        ]
    },
    'juvenile-feather-female': {
        title: 'Juvenile - Feather Female',
        weight: '~59.0kg',
        belt: 'White',
        gender: 'Female',
        format: 'Best of 3 Series',
        competitors: 2,
        matches: [
            {
                round: 'Final',
                match1: { competitor1: '佳玟 郭', competitor2: '思妤 陳', winner: null }
            }
        ]
    },

    // Adult & Master Divisions
    'adult-rooster-male': {
        title: 'Adult - Rooster Male',
        weight: '~57.6kg',
        belt: 'White',
        gender: 'Male',
        format: 'Best of 3 Series',
        competitors: 2,
        matches: [
            {
                round: 'Final',
                match1: { competitor1: '建正 張簡', competitor2: '博堯 詹', winner: null }
            }
        ]
    },
    'adult-light-feather-male': {
        title: 'Adult - Light Feather Male',
        weight: '~64.0kg',
        belt: 'White',
        gender: 'Male',
        format: 'Best of 3 Series',
        competitors: 2,
        matches: [
            {
                round: 'Final',
                match1: { competitor1: '彥碩 陳', competitor2: '黃丞佑 黃', winner: null }
            }
        ]
    },
    'adult-feather-male': {
        title: 'Adult - Feather Male',
        weight: '~70.0kg',
        belt: 'White',
        gender: 'Male',
        format: 'Elimination Bracket',
        competitors: 5,
        matches: [
            {
                round: 'Play-in Match',
                match1: { competitor1: '宗琦 陳', competitor2: '鼎絨 黃', winner: null }
            },
            {
                round: 'Semi-Final 1',
                match1: { competitor1: 'Monk Ho', competitor2: 'Winner of Play-in', winner: null }
            },
            {
                round: 'Semi-Final 2',
                match1: { competitor1: 'Loren Li', competitor2: 'Brian Liu', winner: null }
            },
            {
                round: 'Bronze Medal Match',
                match1: { competitor1: 'Loser of SF1', competitor2: 'Loser of SF2', winner: null }
            },
            {
                round: 'Final',
                match1: { competitor1: 'Winner of SF1', competitor2: 'Winner of SF2', winner: null }
            }
        ]
    },
    'adult-middle-male': {
        title: 'Adult - Middle Male',
        weight: '~82.1kg',
        belt: 'White',
        gender: 'Male',
        format: 'Round Robin',
        competitors: 3,
        matches: [
            {
                round: 'Round 1',
                match1: { competitor1: 'Ian Chan', competitor2: 'Yu-Chen Liu', winner: null }
            },
            {
                round: 'Round 2',
                match1: { competitor1: 'Yu-Chen Liu', competitor2: '陳 登宜', winner: null }
            },
            {
                round: 'Round 3',
                match1: { competitor1: 'Ian Chan', competitor2: '陳 登宜', winner: null }
            }
        ]
    },
    'master30-middle-male': {
        title: 'Master 30 - Middle Male',
        weight: '~82.1kg',
        belt: 'White',
        gender: 'Male',
        format: 'Best of 3 Series',
        competitors: 2,
        matches: [
            {
                round: 'Final',
                match1: { competitor1: '廣義 Brody', competitor2: '冠廷 劉', winner: null }
            }
        ]
    },
    'master36-light-male': {
        title: 'Master 36 - Light Male',
        weight: '~76.0kg',
        belt: 'Blue',
        gender: 'Male',
        format: 'Best of 3 Series',
        competitors: 2,
        matches: [
            {
                round: 'Final',
                match1: { competitor1: 'Philip Ma', competitor2: '啟修 洪', winner: null }
            }
        ]
    }
};
