/**
 * Presentation mapping for the independent About and Media Center pages.
 * It only arranges CMS-provided content; every rendered value comes from the
 * backend payload or from fixed interface copy.
 */
const COPY = {
    ar: {
        about: 'تعارف',
        media: 'المركز الإعلامي',
        vision: 'رؤيتنا',
        mission: 'رسالتنا',
        objectives: 'الأهداف الاستراتيجية',
        achievements: 'الإنجازات بالأرقام',
        board: 'مجلس الإدارة',
        news: 'الأخبار',
        activities: 'الأنشطة',
        albums: 'ألبوم الصور',
        stories: 'قصص نجاح',
        empty: 'لا توجد محتويات منشورة بعد.',
        visionLead: 'رؤية الجمعية ورسالتها وقيمها التي تقوم عليها مبادراتها.',
        objectivesLead: 'أحد عشر هدفاً استراتيجياً توجّه عمل الجمعية وبرامجها خلال الأعوام 2027–2029.',
        principles: 'مبادئنا',
        principlesIntro: 'تسترشد الجمعية في عملها بالقيم المؤسسية التالية.',
        achievementsLead: 'إنجازات الجمعية وأهدافها الاستراتيجية في خدمة المجتمع الفلسطيني بقطاع غزة.',
        boardLead: 'أعضاء مجلس الإدارة الذين يشرفون على حوكمة الجمعية وتوجيه سياساتها.',
        newsLead: 'الأخبار والأنشطة المنشورة.',
        albumsLead: 'ألبومات الصور المنشورة.',
        storiesLead: 'قصص النجاح المنشورة.',
    },
    en: {
        about: 'Who we are',
        media: 'Media centre',
        vision: 'Our vision',
        mission: 'Our mission',
        objectives: 'Strategic Goals',
        achievements: 'Achievements in numbers',
        board: 'Board of directors',
        news: 'News',
        activities: 'Activities',
        albums: 'Photo album',
        stories: 'Success stories',
        empty: 'No published content yet.',
        visionLead: 'The association’s vision, mission, and values that guide its initiatives.',
        objectivesLead: 'Eleven strategic goals guiding the association’s work and programs during 2027–2029.',
        achievementsLead: 'The association’s achievements and strategic goals in serving the Palestinian community in the Gaza Strip.',
        boardLead: 'Members of the board of directors overseeing the association’s governance and policies.',
        newsLead: 'Published news and activities.',
        albumsLead: 'Published photo albums.',
        storiesLead: 'Published success stories.',
        principles: 'Our Principles',
        principlesIntro: 'The association is guided in its work by the following institutional values.',
    },
}

function copyFor(locale) {
    return COPY[locale] ?? COPY.en
}

function array(value) {
    return Array.isArray(value) ? value : []
}

export function aboutVisionPage(content, locale) {
    const copy = copyFor(locale)
    const vision = content?.vision ?? {}
    const mission = content?.mission ?? {}
    const principles = array(content?.principles)

    const blocks = [
        {
            id: 'vision',
            kicker: copy.vision,
            title: vision.title || copy.vision,
            type: 'statements',
            items: [
                { key: 'vision', title: vision.title || copy.vision, body: vision.body },
                { key: 'mission', title: mission.title || copy.mission, body: mission.body },
            ],
            empty: copy.empty,
        },
    ]

    if (principles.length > 0) {
        blocks.push({
            id: 'principles',
            kicker: copy.principles,
            title: copy.principles,
            intro: copy.principlesIntro,
            type: 'principles',
            items: principles,
            empty: copy.empty,
        })
    }

    return {
        eyebrow: copy.about,
        title: copy.vision,
        lead: copy.visionLead,
        blocks,
    }
}

export function aboutObjectivesPage(content, locale) {
    const copy = copyFor(locale)

    return {
        eyebrow: copy.about,
        title: copy.objectives,
        lead: copy.objectivesLead,
        blocks: [
            {
                id: 'strategic-goals',
                kicker: copy.objectives,
                title: copy.objectives,
                type: 'goals',
                items: array(content?.goals),
                empty: copy.empty,
            },
        ],
    }
}

export function aboutAchievementsPage(content, locale) {
    const copy = copyFor(locale)

    return {
        eyebrow: copy.about,
        title: copy.achievements,
        lead: copy.achievementsLead,
        blocks: [
            {
                id: 'achievements',
                kicker: copy.achievements,
                title: copy.achievements,
                type: 'items',
                items: array(content?.achievements),
                empty: copy.empty,
            },
            {
                id: 'strategic-goals',
                kicker: copy.objectives,
                title: copy.objectives,
                type: 'goals',
                items: array(content?.goals),
                empty: copy.empty,
            },
        ],
    }
}

export function aboutBoardPage(content, locale) {
    const copy = copyFor(locale)

    return {
        eyebrow: copy.about,
        title: copy.board,
        lead: copy.boardLead,
        blocks: [
            {
                id: 'board',
                kicker: copy.board,
                title: copy.board,
                type: 'members',
                items: array(content?.board),
                empty: copy.empty,
            },
        ],
    }
}

export function mediaNewsPage(content, locale) {
    const copy = copyFor(locale)

    return {
        eyebrow: copy.media,
        title: copy.news,
        lead: copy.newsLead,
        blocks: [
            {
                id: 'news',
                kicker: copy.news,
                title: copy.news,
                type: 'articles',
                items: array(content?.news),
                empty: copy.empty,
            },
            {
                id: 'activities',
                kicker: copy.activities,
                title: copy.activities,
                type: 'articles',
                items: array(content?.activities),
                empty: copy.empty,
            },
        ],
    }
}

export function mediaAlbumsPage(content, locale) {
    const copy = copyFor(locale)

    return {
        eyebrow: copy.media,
        title: copy.albums,
        lead: copy.albumsLead,
        blocks: [
            {
                id: 'albums',
                kicker: copy.albums,
                title: content?.albums?.title || copy.albums,
                intro: content?.albums?.eyebrow,
                type: 'gallery',
                items: array(content?.albums?.items),
                empty: copy.empty,
            },
        ],
    }
}

export function mediaStoriesPage(content, locale) {
    const copy = copyFor(locale)

    return {
        eyebrow: copy.media,
        title: copy.stories,
        lead: copy.storiesLead,
        blocks: [
            {
                id: 'stories',
                kicker: copy.stories,
                title: content?.stories?.title || copy.stories,
                intro: content?.stories?.eyebrow,
                type: 'stories',
                items: array(content?.stories?.items),
                empty: copy.empty,
            },
        ],
    }
}
