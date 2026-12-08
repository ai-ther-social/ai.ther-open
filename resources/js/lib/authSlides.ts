export type AuthSlideKey =
    | 'calendar'
    | 'scheduling'
    | 'media'
    | 'video'
    | 'team'
    | 'signatures';

interface AuthSlideCopy {
    title: string;
    description: string;
}

export const AUTH_SLIDE_KEYS: AuthSlideKey[] = [
    'calendar',
    'scheduling',
    'media',
    'video',
    'team',
    'signatures',
];

const AUTH_SLIDES: Record<
    'en' | 'pt-BR' | 'es',
    Record<AuthSlideKey, AuthSlideCopy>
> = {
    en: {
        calendar: {
            title: 'Drag-and-drop calendar',
            description:
                'Map your week at a glance and move scheduled posts across connected channels without losing context.',
        },
        scheduling: {
            title: 'One queue for every network',
            description:
                'Schedule posts for Instagram, LinkedIn, X, TikTok, YouTube, and more from a single workflow.',
        },
        media: {
            title: 'Every format, ready to publish',
            description:
                'Publish images, carousels, stories, and reels with previews tailored to each social network.',
        },
        video: {
            title: 'Upload once, publish everywhere',
            description:
                'Send short-form video to TikTok, YouTube Shorts, Instagram Reels, and Facebook Reels from one place.',
        },
        team: {
            title: 'Workspaces for every brand',
            description:
                'Invite teammates, set approval roles, and keep each client or brand in its own workspace.',
        },
        signatures: {
            title: 'Reusable post signatures',
            description:
                'Save hashtags, links, and signoffs once and drop them into any post in a single click.',
        },
    },
    'pt-BR': {
        calendar: {
            title: 'Calendário de arrastar e soltar',
            description:
                'Visualize a semana inteira e mova posts agendados entre canais conectados sem perder o ritmo.',
        },
        scheduling: {
            title: 'Uma fila para todas as redes',
            description:
                'Agende posts para Instagram, LinkedIn, X, TikTok, YouTube e outras redes em um único fluxo.',
        },
        media: {
            title: 'Cada formato pronto para publicar',
            description:
                'Publique imagens, carrosséis, stories e reels com pré-visualização fiel a cada rede social.',
        },
        video: {
            title: 'Envie uma vez, publique em tudo',
            description:
                'Leve seus vídeos curtos para TikTok, YouTube Shorts, Instagram Reels e Facebook Reels em um só lugar.',
        },
        team: {
            title: 'Workspaces para cada marca',
            description:
                'Convide a equipe, defina papéis de aprovação e mantenha cada cliente ou marca separado.',
        },
        signatures: {
            title: 'Assinaturas reutilizáveis',
            description:
                'Salve hashtags, links e encerramentos uma vez e aplique em qualquer post com um clique.',
        },
    },
    es: {
        calendar: {
            title: 'Calendario de arrastrar y soltar',
            description:
                'Visualiza toda tu semana y mueve publicaciones programadas entre canales conectados sin perder contexto.',
        },
        scheduling: {
            title: 'Una cola para cada red',
            description:
                'Programa publicaciones para Instagram, LinkedIn, X, TikTok, YouTube y más desde un solo flujo.',
        },
        media: {
            title: 'Cada formato listo para publicar',
            description:
                'Publica imágenes, carruseles, historias y reels con vistas previas adaptadas a cada red social.',
        },
        video: {
            title: 'Sube una vez, publica en todas',
            description:
                'Envía videos cortos a TikTok, YouTube Shorts, Instagram Reels y Facebook Reels desde un mismo lugar.',
        },
        team: {
            title: 'Workspaces para cada marca',
            description:
                'Invita a tu equipo, asigna roles de aprobación y separa cada cliente o marca en su propio espacio.',
        },
        signatures: {
            title: 'Firmas reutilizables',
            description:
                'Guarda hashtags, enlaces y cierres una vez y agrégalos a cualquier publicación con un clic.',
        },
    },
};

export const authSlidesFor = (
    locale: string,
): Record<AuthSlideKey, AuthSlideCopy> => {
    const normalized = locale.toLowerCase();

    if (normalized.startsWith('pt')) {
        return AUTH_SLIDES['pt-BR'];
    }

    if (normalized.startsWith('es')) {
        return AUTH_SLIDES.es;
    }

    return AUTH_SLIDES.en;
};
