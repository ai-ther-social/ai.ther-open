export type HomeLocale = 'pt-BR' | 'en' | 'es';

export interface HomeCopy {
    aria: {
        mainNav: string;
        openMenu: string;
        closeMenu: string;
        mobileNav: string;
        networks: string;
        heroPreview: string;
        aiSelector: string;
        faqSection: string;
    };
    nav: {
        features: string;
        workspaces: string;
        pricing: string;
        docs: string;
        login: string;
        start: string;
    };
    hero: {
        badge: string;
        titleLine1: string;
        titleLine2Lead: string;
        titleEmphasis: string;
        subtitle: string;
        primaryCta: string;
        secondaryCta: string;
        networksCaption: string;
    };
    heroPreview: {
        urlLabel: string;
        mcpBadge: string;
        publishTitle: string;
        newPostLabel: string;
        monthLabel: string;
        todayLabel: string;
        weekLabel: string;
        days: [string, string, string, string, string];
        agents: {
            claude: {
                name: string;
                sessionTitle: string;
                prompt: string;
                reply: string;
                toolCall: string;
                toolMeta: string;
                posts: Array<{
                    dayIndex: number;
                    time: string;
                    platform:
                        | 'instagram'
                        | 'linkedin'
                        | 'tiktok'
                        | 'x'
                        | 'youtube'
                        | 'threads';
                    title: string;
                    status: string;
                }>;
            };
            chatgpt: {
                name: string;
                sessionTitle: string;
                prompt: string;
                reply: string;
                toolCall: string;
                toolMeta: string;
                posts: Array<{
                    dayIndex: number;
                    time: string;
                    platform:
                        | 'instagram'
                        | 'linkedin'
                        | 'tiktok'
                        | 'x'
                        | 'youtube'
                        | 'threads';
                    title: string;
                    status: string;
                }>;
            };
        };
    };
    audience: {
        eyebrow: string;
        title: string;
        cards: Array<{
            id: 'creators' | 'managers' | 'agencies' | 'founders';
            title: string;
            description: string;
        }>;
    };
    workspaces: {
        eyebrow: string;
        title: string;
        items: Array<{
            id: 'isolated' | 'approvals' | 'ideas';
            title: string;
            description: string;
        }>;
        preview: {
            isolated: Array<{
                name: string;
                scheduled: string;
                role: string;
            }>;
            approvals: {
                postTitle: string;
                statusBadge: string;
                author: string;
                comment: string;
                approveButton: string;
                approvedBadge: string;
            };
            ideas: {
                rssLabel: string;
                cards: Array<{
                    stage: string;
                    title: string;
                    source: string;
                }>;
            };
        };
    };
    features: {
        composer: {
            eyebrow: string;
            title: string;
            description: string;
            bullets: string[];
            visual: {
                header: string;
                postMode: string;
                pollMode: string;
                caption: string;
                firstCommentLabel: string;
                firstCommentText: string;
                coverLabel: string;
                previewLabel: string;
                mediaSources: string;
            };
        };
        calendar: {
            eyebrow: string;
            title: string;
            description: string;
            bullets: string[];
            visual: {
                title: string;
                calendarTab: string;
                boardTab: string;
                queueBadge: string;
                recurringBadge: string;
                columns: Array<{
                    day: string;
                    items: Array<{
                        time: string;
                        platform:
                            | 'instagram'
                            | 'linkedin'
                            | 'tiktok'
                            | 'x'
                            | 'youtube'
                            | 'pinterest'
                            | 'threads'
                            | 'facebook'
                            | 'telegram';
                        label: string;
                        queued?: boolean;
                    }>;
                }>;
            };
        };
        aiMcp: {
            eyebrow: string;
            title: string;
            description: string;
            bullets: string[];
            visual: {
                statusLabel: string;
                prompt: string;
                toneChips: string[];
                toolsCount: string;
                resultBadge: string;
                resultLines: string[];
            };
        };
        repurposeInsights: {
            eyebrow: string;
            title: string;
            description: string;
            bullets: string[];
            visual: {
                repurposeTitle: string;
                repurposeStatus: string;
                sourceLabel: string;
                targetLabel: string;
                metrics: Array<{
                    label: string;
                    value: string;
                    delta: string;
                }>;
                heatmapLabel: string;
                heatmapLegendLow: string;
                heatmapLegendHigh: string;
            };
        };
    };
    faq: {
        eyebrow: string;
        title: string;
        items: Array<{
            question: string;
            answer: string;
        }>;
    };
    finalCta: {
        title: string;
        description: string;
        primaryCta: string;
        secondaryCta: string;
    };
    footer: {
        pricing: string;
        docs: string;
        privacy: string;
        terms: string;
        cookies: string;
    };
}

export const homeCopy: Record<HomeLocale, HomeCopy> = {
    'pt-BR': {
        aria: {
            mainNav: 'Navegação principal',
            openMenu: 'Abrir menu de navegação',
            closeMenu: 'Fechar menu de navegação',
            mobileNav: 'Navegação móvel',
            networks: '9 redes sociais suportadas no lançamento',
            heroPreview: 'Prévia interativa do calendário e MCP do ai.ther',
            aiSelector: 'Escolher assistente de IA na prévia',
            faqSection: 'Perguntas frequentes',
        },
        nav: {
            features: 'Recursos',
            workspaces: 'Workspaces',
            pricing: 'Preços',
            docs: 'Docs',
            login: 'Entrar',
            start: 'Começar agora',
        },
        hero: {
            badge: '9 redes sociais, 1 calendário e servidor MCP nativo',
            titleLine1: 'Publique em todas as redes',
            titleLine2Lead: 'com seus',
            titleEmphasis: 'agentes',
            subtitle:
                'Escreva uma vez, adapte para cada canal ou conecte Claude e ChatGPT via MCP para planejar, agendar e medir sua rotina social em minutos.',
            primaryCta: 'Ver planos e começar',
            secondaryCta: 'Criar conta',
            networksCaption: 'Conecte até 9 redes no mesmo workspace',
        },
        heroPreview: {
            urlLabel: 'app.aither.social/publish',
            mcpBadge: 'MCP ativo',
            publishTitle: 'Publicar',
            newPostLabel: 'Novo post',
            monthLabel: 'Dezembro 2026',
            todayLabel: 'Hoje',
            weekLabel: 'Semana',
            days: ['Seg 7', 'Ter 8', 'Qua 9', 'Qui 10', 'Sex 11'],
            agents: {
                claude: {
                    name: 'Claude',
                    sessionTitle: 'Semana do Studio Sol',
                    prompt: 'Planeje a semana no ai.ther: lançamento da coleção, bastidores no estúdio e enquete para sexta.',
                    reply: 'Pronto. Conferi seus canais conectados e preenchi os horários livres da fila.',
                    toolCall: 'schedule_posts via MCP',
                    toolMeta: '5 posts agendados em 4 redes',
                    posts: [
                        {
                            dayIndex: 0,
                            time: '09:00',
                            platform: 'instagram',
                            title: 'Carrossel lançamento',
                            status: 'Agendado',
                        },
                        {
                            dayIndex: 1,
                            time: '11:30',
                            platform: 'linkedin',
                            title: 'Bastidores do produto',
                            status: 'Agendado',
                        },
                        {
                            dayIndex: 2,
                            time: '14:00',
                            platform: 'tiktok',
                            title: 'Corte vertical 30s',
                            status: 'Na fila',
                        },
                        {
                            dayIndex: 3,
                            time: '10:00',
                            platform: 'youtube',
                            title: 'Shorts passo a passo',
                            status: 'Agendado',
                        },
                        {
                            dayIndex: 4,
                            time: '16:00',
                            platform: 'threads',
                            title: 'Enquete da comunidade',
                            status: 'Revisão',
                        },
                    ],
                },
                chatgpt: {
                    name: 'ChatGPT',
                    sessionTitle: 'Campanha de Dezembro',
                    prompt: 'Reaproveite o Reel de segunda para TikTok e Shorts e crie um resumo direto para X e LinkedIn.',
                    reply: 'Feito. Adaptei legendas, primeiro comentário no LinkedIn e encaixei tudo nos horários de pico.',
                    toolCall: 'repurpose_and_queue via MCP',
                    toolMeta: '4 entregas prontas no calendário',
                    posts: [
                        {
                            dayIndex: 0,
                            time: '10:00',
                            platform: 'instagram',
                            title: 'Reel principal 45s',
                            status: 'Publicado',
                        },
                        {
                            dayIndex: 1,
                            time: '12:00',
                            platform: 'tiktok',
                            title: 'Versão TikTok auto',
                            status: 'Agendado',
                        },
                        {
                            dayIndex: 2,
                            time: '09:30',
                            platform: 'x',
                            title: 'Thread resumo 4 itens',
                            status: 'Agendado',
                        },
                        {
                            dayIndex: 3,
                            time: '15:00',
                            platform: 'linkedin',
                            title: 'Post + 1o comentário',
                            status: 'Agendado',
                        },
                        {
                            dayIndex: 4,
                            time: '11:00',
                            platform: 'youtube',
                            title: 'Shorts com capa custom',
                            status: 'Na fila',
                        },
                    ],
                },
            },
        },
        audience: {
            eyebrow: 'Feito para quem publica de verdade',
            title: 'Seja para um perfil ou para vários clientes',
            cards: [
                {
                    id: 'creators',
                    title: 'Criadores',
                    description:
                        'Multiplique alcance levando seu vídeo principal para Instagram, TikTok e YouTube Shorts sem retrabalho manual.',
                },
                {
                    id: 'managers',
                    title: 'Social media',
                    description:
                        'Organize calendários, filas inteligentes e aprovações sem passar o dia copiando legenda de aba em aba.',
                },
                {
                    id: 'agencies',
                    title: 'Agências',
                    description:
                        'Separe cada cliente em seu próprio workspace com permissões de equipe, notas internas e histórico claro.',
                },
                {
                    id: 'founders',
                    title: 'Founders e times',
                    description:
                        'Mantenha presença constante no LinkedIn, X e Threads usando o assistente de IA ou seu agente via MCP.',
                },
            ],
        },
        workspaces: {
            eyebrow: 'Workspaces e colaboração',
            title: 'Sua operação social organizada por marca',
            items: [
                {
                    id: 'isolated',
                    title: 'Um workspace isolado por cliente',
                    description:
                        'Canais, filas, ideias, mídias e relatórios ficam separados por marca, com papéis de dono, editor e visualizador.',
                },
                {
                    id: 'approvals',
                    title: 'Aprovação de posts e notas com @menções',
                    description:
                        'Envie rascunhos para revisão antes de ir ao ar. O time comenta direto no post com @menções e reações.',
                },
                {
                    id: 'ideas',
                    title: 'Quadro de ideias e importação via RSS',
                    description:
                        'Capture pautas em estágios visuais, puxe novidades de feeds RSS e transforme cada ideia em rascunho com um clique.',
                },
            ],
            preview: {
                isolated: [
                    {
                        name: 'Studio Sol',
                        scheduled: '12 agendados na semana',
                        role: 'Editor',
                    },
                    {
                        name: 'Café Aurora',
                        scheduled: '7 agendados na semana',
                        role: 'Aprovação',
                    },
                    {
                        name: 'Norte Lab',
                        scheduled: '5 agendados na semana',
                        role: 'Dono',
                    },
                ],
                approvals: {
                    postTitle: 'Carrossel: 3 aprendizados do lançamento',
                    statusBadge: 'Aguardando revisão',
                    author: 'Marina',
                    comment:
                        '@lucas ajustei o gancho da capa e adicionei o primeiro comentário no LinkedIn.',
                    approveButton: 'Aprovar para publicação',
                    approvedBadge: 'Aprovado e agendado',
                },
                ideas: {
                    rssLabel: 'Feed RSS conectado',
                    cards: [
                        {
                            stage: 'Ideia',
                            title: 'Comparativo de formatos curtos em 2026',
                            source: 'RSS Blog',
                        },
                        {
                            stage: 'Roteiro',
                            title: 'Tour rápido pelo fluxo com MCP no Claude',
                            source: 'Time',
                        },
                        {
                            stage: 'Pronto',
                            title: 'Checklist de capa para Reels e Shorts',
                            source: 'Template',
                        },
                    ],
                },
            },
        },
        features: {
            composer: {
                eyebrow: 'Compositor multi-rede',
                title: 'Crie uma vez e adapte cada detalhe por rede',
                description:
                    'Veja a prévia fiel de cada canal lado a lado antes de agendar. Personalize formatos sem perder velocidade.',
                bullets: [
                    'Prévias reais por rede com edição independente de texto',
                    'Primeiro comentário no Instagram e LinkedIn, e enquetes no X e Threads',
                    'Capas personalizadas para Reels, TikTok e YouTube Shorts',
                    'Importe mídias direto do Canva, Unsplash, Giphy e Google Drive',
                ],
                visual: {
                    header: 'Novo post multi-rede',
                    postMode: 'Post',
                    pollMode: 'Enquete',
                    caption:
                        'Lançamos o novo guia de conteúdo: 3 formatos curtos que mantêm consistência toda semana.',
                    firstCommentLabel: 'Primeiro comentário (LinkedIn + IG)',
                    firstCommentText:
                        'Link do checklist completo fixado aqui nos comentários.',
                    coverLabel: 'Capa customizada: Reel e Shorts',
                    previewLabel: 'Prévia em tempo real',
                    mediaSources: 'Canva · Unsplash · Giphy · Drive',
                },
            },
            calendar: {
                eyebrow: 'Calendário, Quadro e Filas',
                title: 'Visualize a semana inteira e publique no piloto automático',
                description:
                    'Alterne entre calendário semanal, mensal e quadro de publicação. Configure filas com janelas recomendadas por canal.',
                bullets: [
                    'Calendário visual por semana ou mês e quadro Kanban de status',
                    'Filas inteligentes com horários fixos para cada canal conectado',
                    'Posts recorrentes para séries fixas e conteúdos perenes',
                    'Edite horários e textos em segundos sem quebrar a sequência',
                ],
                visual: {
                    title: 'Calendário editorial',
                    calendarTab: 'Calendário',
                    boardTab: 'Quadro',
                    queueBadge: 'Fila inteligente',
                    recurringBadge: 'Recorrente',
                    columns: [
                        {
                            day: 'Seg 7',
                            items: [
                                {
                                    time: '09:00',
                                    platform: 'instagram',
                                    label: 'Carrossel guia',
                                    queued: true,
                                },
                                {
                                    time: '12:30',
                                    platform: 'x',
                                    label: 'Thread curta',
                                },
                            ],
                        },
                        {
                            day: 'Qua 9',
                            items: [
                                {
                                    time: '10:00',
                                    platform: 'linkedin',
                                    label: 'Estudo de caso',
                                    queued: true,
                                },
                                {
                                    time: '18:00',
                                    platform: 'tiktok',
                                    label: 'Bastidores 30s',
                                },
                            ],
                        },
                        {
                            day: 'Sex 11',
                            items: [
                                {
                                    time: '11:00',
                                    platform: 'youtube',
                                    label: 'Shorts semanal',
                                    queued: true,
                                },
                                {
                                    time: '15:00',
                                    platform: 'telegram',
                                    label: 'Resumo no canal',
                                },
                            ],
                        },
                    ],
                },
            },
            aiMcp: {
                eyebrow: 'IA nativa + Servidor MCP',
                title: 'Assistente no editor e agentes de IA via MCP',
                description:
                    'Reescreva legendas, gere texto alternativo e crie pautas no editor, ou conecte Claude e ChatGPT diretamente ao seu workspace.',
                bullets: [
                    'Mais de 70 ferramentas MCP para rascunhos, agendamentos, aprovações e métricas',
                    'Reescrita no compositor: encurte, expanda ou troque o tom em um clique',
                    'Geração de alt-text acessível e novas ideias direto do painel',
                ],
                visual: {
                    statusLabel: 'Conectado via MCP',
                    prompt: 'Crie 3 variações mais diretas para LinkedIn e Threads e coloque nos próximos horários livres.',
                    toneChips: ['Encurtar', 'Tom casual', 'Alt-text IA'],
                    toolsCount: '70+ ferramentas MCP',
                    resultBadge: '3 rascunhos prontos na fila',
                    resultLines: [
                        'LinkedIn: gancho objetivo + 1o comentário',
                        'Threads: versão conversacional em 2 blocos',
                        'Alt-text gerado automaticamente para 2 imagens',
                    ],
                },
            },
            repurposeInsights: {
                eyebrow: 'Reaproveitamento e Insights',
                title: 'Reaproveite vídeos e acompanhe o que gera resultado',
                description:
                    'Transforme vídeos publicados em novas entregas automáticas entre canais e consulte alcance, engajamento e mapa de consistência.',
                bullets: [
                    'Reaproveitamento automático de vídeos do Instagram e Facebook para outras redes',
                    'Ative, pause ou retome fluxos de republicação quando quiser',
                    'Painel de Insights com alcance, engajamento, top posts e exportação',
                    'Mapa de calor de atividade para acompanhar sua regularidade semanal',
                ],
                visual: {
                    repurposeTitle: 'Fluxo de vídeo automático',
                    repurposeStatus: 'Ativo',
                    sourceLabel: 'Origem: Instagram Reels',
                    targetLabel: 'Destino: TikTok + YouTube Shorts',
                    metrics: [
                        { label: 'Alcance', value: '24,5k', delta: '+18%' },
                        { label: 'Engajamento', value: '6,1%', delta: '+1,4%' },
                        { label: 'Seguidores', value: '+312', delta: '30d' },
                    ],
                    heatmapLabel: 'Mapa de atividade (últimas 4 semanas)',
                    heatmapLegendLow: 'Menos',
                    heatmapLegendHigh: 'Mais',
                },
            },
        },
        faq: {
            eyebrow: 'Perguntas frequentes',
            title: 'Dúvidas comuns antes de começar',
            items: [
                {
                    question:
                        'Quais redes sociais estão disponíveis no ai.ther?',
                    answer: 'No lançamento, você conecta 9 redes no mesmo workspace: Instagram, Facebook, LinkedIn, X, TikTok, YouTube Shorts, Pinterest, Threads e Telegram.',
                },
                {
                    question:
                        'Como funciona o servidor MCP com Claude e ChatGPT?',
                    answer: 'Cada workspace possui um servidor MCP dedicado com mais de 70 ferramentas. Depois de conectar seu assistente, ele pode listar canais, criar rascunhos, agendar posts, gerenciar ideias e consultar métricas.',
                },
                {
                    question:
                        'Posso separar clientes diferentes na mesma conta?',
                    answer: 'Sim. Você cria workspaces isolados para cada marca ou cliente, com canais, filas, quadro de ideias, aprovações e membros independentes.',
                },
                {
                    question:
                        'O ai.ther publica direto ou posso revisar antes?',
                    answer: 'Você escolhe. Pode publicar imediatamente, agendar no calendário, usar filas automáticas ou exigir aprovação interna da equipe antes de o post ir ao ar.',
                },
                {
                    question:
                        'Como funciona o reaproveitamento automático de vídeos?',
                    answer: 'Você conecta uma fonte de vídeo no Instagram ou Facebook e define os canais de destino. O ai.ther adapta legenda e formato e agenda ou publica automaticamente, podendo pausar a qualquer momento.',
                },
                {
                    question: 'Onde vejo os limites e preços de cada plano?',
                    answer: 'Todos os planos (Anjo, Querubim e Serafim) têm valores, limites de workspaces, membros e créditos detalhados na página de Preços, com opção mensal ou anual.',
                },
            ],
        },
        finalCta: {
            title: 'Pronto para colocar seu calendário social nos trilhos?',
            description:
                'Conecte suas redes, organize seus workspaces e deixe a IA cuidar do trabalho repetitivo enquanto você mantém o controle criativo.',
            primaryCta: 'Ver planos e começar',
            secondaryCta: 'Fazer login',
        },
        footer: {
            pricing: 'Preços',
            docs: 'Documentação',
            privacy: 'Privacidade',
            terms: 'Termos',
            cookies: 'Cookies',
        },
    },
    en: {
        aria: {
            mainNav: 'Primary navigation',
            openMenu: 'Open navigation menu',
            closeMenu: 'Close navigation menu',
            mobileNav: 'Mobile navigation',
            networks: '9 supported launch social networks',
            heroPreview: 'Interactive preview of ai.ther calendar and MCP',
            aiSelector: 'Select AI assistant in preview',
            faqSection: 'Frequently asked questions',
        },
        nav: {
            features: 'Features',
            workspaces: 'Workspaces',
            pricing: 'Pricing',
            docs: 'Docs',
            login: 'Log in',
            start: 'Get started',
        },
        hero: {
            badge: '9 social networks, 1 calendar, native MCP server',
            titleLine1: 'Publish across every network',
            titleLine2Lead: 'with AI',
            titleEmphasis: 'agents',
            subtitle:
                'Write once, tailor for each channel, or connect Claude and ChatGPT via MCP to plan, schedule, and measure your social routine in minutes.',
            primaryCta: 'See plans and start',
            secondaryCta: 'Create account',
            networksCaption: 'Connect 9 social networks in one workspace',
        },
        heroPreview: {
            urlLabel: 'app.aither.social/publish',
            mcpBadge: 'MCP live',
            publishTitle: 'Publish',
            newPostLabel: 'New post',
            monthLabel: 'December 2026',
            todayLabel: 'Today',
            weekLabel: 'Week',
            days: ['Mon 7', 'Tue 8', 'Wed 9', 'Thu 10', 'Fri 11'],
            agents: {
                claude: {
                    name: 'Claude',
                    sessionTitle: 'Studio Sol week',
                    prompt: 'Plan next week in ai.ther: new collection launch, studio behind the scenes, and a Friday community poll.',
                    reply: 'Done. I checked your connected channels and filled the next open queue slots.',
                    toolCall: 'schedule_posts via MCP',
                    toolMeta: '5 posts scheduled across 4 networks',
                    posts: [
                        {
                            dayIndex: 0,
                            time: '09:00',
                            platform: 'instagram',
                            title: 'Launch carousel',
                            status: 'Scheduled',
                        },
                        {
                            dayIndex: 1,
                            time: '11:30',
                            platform: 'linkedin',
                            title: 'Behind the scenes',
                            status: 'Scheduled',
                        },
                        {
                            dayIndex: 2,
                            time: '14:00',
                            platform: 'tiktok',
                            title: '30s vertical clip',
                            status: 'Queued',
                        },
                        {
                            dayIndex: 3,
                            time: '10:00',
                            platform: 'youtube',
                            title: 'Step by step Short',
                            status: 'Scheduled',
                        },
                        {
                            dayIndex: 4,
                            time: '16:00',
                            platform: 'threads',
                            title: 'Community poll',
                            status: 'In review',
                        },
                    ],
                },
                chatgpt: {
                    name: 'ChatGPT',
                    sessionTitle: 'December campaign',
                    prompt: 'Repurpose Monday Reel to TikTok and Shorts, and draft a tight recap for X and LinkedIn.',
                    reply: 'All set. I adapted captions, added a LinkedIn first comment, and scheduled peak slots.',
                    toolCall: 'repurpose_and_queue via MCP',
                    toolMeta: '4 deliverables ready on calendar',
                    posts: [
                        {
                            dayIndex: 0,
                            time: '10:00',
                            platform: 'instagram',
                            title: 'Main 45s Reel',
                            status: 'Published',
                        },
                        {
                            dayIndex: 1,
                            time: '12:00',
                            platform: 'tiktok',
                            title: 'Auto TikTok cut',
                            status: 'Scheduled',
                        },
                        {
                            dayIndex: 2,
                            time: '09:30',
                            platform: 'x',
                            title: '4-part recap thread',
                            status: 'Scheduled',
                        },
                        {
                            dayIndex: 3,
                            time: '15:00',
                            platform: 'linkedin',
                            title: 'Post + first comment',
                            status: 'Scheduled',
                        },
                        {
                            dayIndex: 4,
                            time: '11:00',
                            platform: 'youtube',
                            title: 'Short + custom cover',
                            status: 'Queued',
                        },
                    ],
                },
            },
        },
        audience: {
            eyebrow: 'Built for teams that ship consistently',
            title: 'Whether you post for yourself or for multiple brands',
            cards: [
                {
                    id: 'creators',
                    title: 'Creators',
                    description:
                        'Grow reach by taking your main video across Instagram, TikTok, and YouTube Shorts without manual re-uploads.',
                },
                {
                    id: 'managers',
                    title: 'Social media managers',
                    description:
                        'Run visual calendars, smart queues, and approvals without spending the day copying captions across tabs.',
                },
                {
                    id: 'agencies',
                    title: 'Agencies',
                    description:
                        'Keep every client in an isolated workspace with team roles, internal notes, and clean approval trails.',
                },
                {
                    id: 'founders',
                    title: 'Founders & teams',
                    description:
                        'Stay active on LinkedIn, X, and Threads with the built-in AI writer or your favorite agent over MCP.',
                },
            ],
        },
        workspaces: {
            eyebrow: 'Workspaces & collaboration',
            title: 'Keep every brand and approval in one calm flow',
            items: [
                {
                    id: 'isolated',
                    title: 'One isolated workspace per client',
                    description:
                        'Channels, queues, ideas, media, and reports stay cleanly separated per brand with owner, editor, and viewer roles.',
                },
                {
                    id: 'approvals',
                    title: 'Post approvals and @mentions',
                    description:
                        'Send drafts for review before publishing. Teammates leave internal notes with @mentions and reactions right on the post.',
                },
                {
                    id: 'ideas',
                    title: 'Content ideas board and RSS feeds',
                    description:
                        'Track ideas across Kanban stages, pull fresh stories from RSS feeds, and turn any card into a scheduled post.',
                },
            ],
            preview: {
                isolated: [
                    {
                        name: 'Studio Sol',
                        scheduled: '12 scheduled this week',
                        role: 'Editor',
                    },
                    {
                        name: 'Cafe Aurora',
                        scheduled: '7 scheduled this week',
                        role: 'Review',
                    },
                    {
                        name: 'Norte Lab',
                        scheduled: '5 scheduled this week',
                        role: 'Owner',
                    },
                ],
                approvals: {
                    postTitle: 'Carousel: 3 lessons from our launch week',
                    statusBadge: 'Ready for review',
                    author: 'Marina',
                    comment:
                        '@lucas tightened the cover hook and added the LinkedIn first comment.',
                    approveButton: 'Approve to publish',
                    approvedBadge: 'Approved & scheduled',
                },
                ideas: {
                    rssLabel: 'RSS feed connected',
                    cards: [
                        {
                            stage: 'Idea',
                            title: 'Short-form video benchmarks for 2026',
                            source: 'Blog RSS',
                        },
                        {
                            stage: 'Drafting',
                            title: 'Quick walkthrough of MCP scheduling in Claude',
                            source: 'Team',
                        },
                        {
                            stage: 'Ready',
                            title: 'Custom cover checklist for Reels and Shorts',
                            source: 'Template',
                        },
                    ],
                },
            },
        },
        features: {
            composer: {
                eyebrow: 'Multi-network composer',
                title: 'Write once and tailor every network with live previews',
                description:
                    'Preview how each post renders per channel before you hit schedule. Adapt copy, covers, and interactive formats in one place.',
                bullets: [
                    'Live per-network previews with independent caption tailoring',
                    'First comments on Instagram and LinkedIn, plus polls on X and Threads',
                    'Custom covers and thumbnails for Reels, TikTok, and YouTube Shorts',
                    'Import assets directly from Canva, Unsplash, Giphy, and Google Drive',
                ],
                visual: {
                    header: 'New multi-network post',
                    postMode: 'Post',
                    pollMode: 'Poll',
                    caption:
                        'Our new content playbook is live: 3 short formats that keep your weekly calendar consistent.',
                    firstCommentLabel: 'First comment (LinkedIn + IG)',
                    firstCommentText:
                        'Full checklist link pinned right here in the comments.',
                    coverLabel: 'Custom cover: Reel & Shorts',
                    previewLabel: 'Live channel preview',
                    mediaSources: 'Canva · Unsplash · Giphy · Drive',
                },
            },
            calendar: {
                eyebrow: 'Calendar, Board & Smart Queues',
                title: 'See your whole week and schedule on autopilot',
                description:
                    'Switch between week or month calendar views and a Kanban publish board. Set per-channel queues with recommended posting windows.',
                bullets: [
                    'Week and month visual calendar plus a Kanban publish board',
                    'Smart queues with custom posting schedules per connected channel',
                    'Recurring posts for weekly series and evergreen content',
                    'Adjust times or captions in seconds without breaking your queue',
                ],
                visual: {
                    title: 'Editorial calendar',
                    calendarTab: 'Calendar',
                    boardTab: 'Board',
                    queueBadge: 'Smart queue',
                    recurringBadge: 'Recurring',
                    columns: [
                        {
                            day: 'Mon 7',
                            items: [
                                {
                                    time: '09:00',
                                    platform: 'instagram',
                                    label: 'Playbook carousel',
                                    queued: true,
                                },
                                {
                                    time: '12:30',
                                    platform: 'x',
                                    label: 'Short thread',
                                },
                            ],
                        },
                        {
                            day: 'Wed 9',
                            items: [
                                {
                                    time: '10:00',
                                    platform: 'linkedin',
                                    label: 'Customer story',
                                    queued: true,
                                },
                                {
                                    time: '18:00',
                                    platform: 'tiktok',
                                    label: '30s studio clip',
                                },
                            ],
                        },
                        {
                            day: 'Fri 11',
                            items: [
                                {
                                    time: '11:00',
                                    platform: 'youtube',
                                    label: 'Weekly Short',
                                    queued: true,
                                },
                                {
                                    time: '15:00',
                                    platform: 'telegram',
                                    label: 'Channel digest',
                                },
                            ],
                        },
                    ],
                },
            },
            aiMcp: {
                eyebrow: 'AI Writing + MCP Server',
                title: 'Built-in AI writing and native MCP for Claude & ChatGPT',
                description:
                    'Rewrite captions, adjust tone, and generate alt-text right in the composer, or connect Claude and ChatGPT directly to your workspace.',
                bullets: [
                    '70+ MCP tools to draft, preview, schedule, approve, and read analytics',
                    'In-editor AI assistant to shorten, expand, or shift tone in one click',
                    'Automatic accessible alt-text and fresh content ideas on demand',
                ],
                visual: {
                    statusLabel: 'Connected via MCP',
                    prompt: 'Draft 3 tighter versions for LinkedIn and Threads and place them in the next open slots.',
                    toneChips: ['Shorten', 'Casual tone', 'AI Alt-text'],
                    toolsCount: '70+ MCP tools',
                    resultBadge: '3 drafts added to queue',
                    resultLines: [
                        'LinkedIn: punchy hook + first comment ready',
                        'Threads: conversational 2-part post',
                        'Accessible alt-text generated for 2 images',
                    ],
                },
            },
            repurposeInsights: {
                eyebrow: 'Video Repurposing & Insights',
                title: 'Repurpose videos automatically and track what grows',
                description:
                    'Turn published videos into cross-channel posts automatically, then review reach, engagement, top posts, and your activity heatmap.',
                bullets: [
                    'Auto-fetch source videos from Instagram and Facebook and adapt across channels',
                    'Activate, pause, or resume repurposing flows anytime',
                    'Cross-channel Insights with reach, engagement, followers, and CSV export',
                    'Posting activity heatmap to keep your weekly cadence visible',
                ],
                visual: {
                    repurposeTitle: 'Automatic video flow',
                    repurposeStatus: 'Active',
                    sourceLabel: 'Source: Instagram Reels',
                    targetLabel: 'Targets: TikTok + YouTube Shorts',
                    metrics: [
                        { label: 'Reach', value: '24.5k', delta: '+18%' },
                        { label: 'Engagement', value: '6.1%', delta: '+1.4%' },
                        { label: 'Followers', value: '+312', delta: '30d' },
                    ],
                    heatmapLabel: 'Posting activity heatmap (last 4 weeks)',
                    heatmapLegendLow: 'Less',
                    heatmapLegendHigh: 'More',
                },
            },
        },
        faq: {
            eyebrow: 'Frequently asked questions',
            title: 'Straight answers before you start',
            items: [
                {
                    question: 'Which social networks are supported at launch?',
                    answer: 'You can connect 9 social networks in one workspace: Instagram, Facebook, LinkedIn, X, TikTok, YouTube Shorts, Pinterest, Threads, and Telegram.',
                },
                {
                    question:
                        'How does the MCP server work with Claude and ChatGPT?',
                    answer: 'Each workspace includes a dedicated MCP server exposing 70+ tools. Once connected, your AI assistant can inspect channels, create drafts, schedule posts, manage ideas, and read insights.',
                },
                {
                    question:
                        'Can I separate different clients in the same account?',
                    answer: 'Yes. Create isolated workspaces for each brand or client with separate social accounts, queues, idea boards, approvals, and team roles.',
                },
                {
                    question:
                        'Does ai.ther publish automatically or wait for approval?',
                    answer: 'You decide per post. Publish immediately, schedule on the calendar, fill smart queues, or require team approval before anything goes live.',
                },
                {
                    question: 'How does automatic video repurposing work?',
                    answer: 'Connect a source channel from Instagram or Facebook and pick destination channels. ai.ther adapts captions and formats automatically, and you can pause or resume anytime.',
                },
                {
                    question: 'Where can I check plan limits and pricing?',
                    answer: 'All plans (Anjo, Querubim, and Serafim) list exact workspace, member, and credit limits on the Pricing page with monthly and annual options.',
                },
            ],
        },
        finalCta: {
            title: 'Ready to put your social calendar on track?',
            description:
                'Connect your networks, organize your workspaces, and let AI handle the repetitive scheduling while you keep full creative control.',
            primaryCta: 'See plans and start',
            secondaryCta: 'Log in',
        },
        footer: {
            pricing: 'Pricing',
            docs: 'Docs',
            privacy: 'Privacy',
            terms: 'Terms',
            cookies: 'Cookies',
        },
    },
    es: {
        aria: {
            mainNav: 'Navegación principal',
            openMenu: 'Abrir menú de navegación',
            closeMenu: 'Cerrar menú de navegación',
            mobileNav: 'Navegación móvil',
            networks: '9 redes sociales compatibles en el lanzamiento',
            heroPreview:
                'Vista previa interactiva del calendario y MCP de ai.ther',
            aiSelector: 'Elegir asistente de IA en la vista previa',
            faqSection: 'Preguntas frecuentes',
        },
        nav: {
            features: 'Funciones',
            workspaces: 'Workspaces',
            pricing: 'Precios',
            docs: 'Docs',
            login: 'Entrar',
            start: 'Empezar ahora',
        },
        hero: {
            badge: '9 redes sociales, 1 calendario y servidor MCP nativo',
            titleLine1: 'Publica en todas tus redes',
            titleLine2Lead: 'con tus',
            titleEmphasis: 'agentes',
            subtitle:
                'Escribe una vez, adapta cada canal o conecta Claude y ChatGPT por MCP para planificar, programar y medir tu rutina social en minutos.',
            primaryCta: 'Ver planes y empezar',
            secondaryCta: 'Crear cuenta',
            networksCaption: 'Conecta 9 redes sociales en el mismo workspace',
        },
        heroPreview: {
            urlLabel: 'app.aither.social/publish',
            mcpBadge: 'MCP activo',
            publishTitle: 'Publicar',
            newPostLabel: 'Nuevo post',
            monthLabel: 'Diciembre 2026',
            todayLabel: 'Hoy',
            weekLabel: 'Semana',
            days: ['Lun 7', 'Mar 8', 'Mié 9', 'Jue 10', 'Vie 11'],
            agents: {
                claude: {
                    name: 'Claude',
                    sessionTitle: 'Semana de Studio Sol',
                    prompt: 'Planifica la semana en ai.ther: lanzamiento de colección, detrás de cámaras y encuesta el viernes.',
                    reply: 'Listo. Revisé tus canales conectados y completé los próximos horarios libres de la cola.',
                    toolCall: 'schedule_posts vía MCP',
                    toolMeta: '5 posts programados en 4 redes',
                    posts: [
                        {
                            dayIndex: 0,
                            time: '09:00',
                            platform: 'instagram',
                            title: 'Carrusel lanzamiento',
                            status: 'Programado',
                        },
                        {
                            dayIndex: 1,
                            time: '11:30',
                            platform: 'linkedin',
                            title: 'Detrás de cámaras',
                            status: 'Programado',
                        },
                        {
                            dayIndex: 2,
                            time: '14:00',
                            platform: 'tiktok',
                            title: 'Clip vertical 30s',
                            status: 'En cola',
                        },
                        {
                            dayIndex: 3,
                            time: '10:00',
                            platform: 'youtube',
                            title: 'Short paso a paso',
                            status: 'Programado',
                        },
                        {
                            dayIndex: 4,
                            time: '16:00',
                            platform: 'threads',
                            title: 'Encuesta comunidad',
                            status: 'Revisión',
                        },
                    ],
                },
                chatgpt: {
                    name: 'ChatGPT',
                    sessionTitle: 'Campaña de Diciembre',
                    prompt: 'Reutiliza el Reel del lunes para TikTok y Shorts y redacta un resumen breve para X y LinkedIn.',
                    reply: 'Hecho. Adapté los textos, añadí el primer comentario en LinkedIn y programé los mejores horarios.',
                    toolCall: 'repurpose_and_queue vía MCP',
                    toolMeta: '4 entregas listas en el calendario',
                    posts: [
                        {
                            dayIndex: 0,
                            time: '10:00',
                            platform: 'instagram',
                            title: 'Reel principal 45s',
                            status: 'Publicado',
                        },
                        {
                            dayIndex: 1,
                            time: '12:00',
                            platform: 'tiktok',
                            title: 'Versión TikTok auto',
                            status: 'Programado',
                        },
                        {
                            dayIndex: 2,
                            time: '09:30',
                            platform: 'x',
                            title: 'Hilo resumen 4 partes',
                            status: 'Programado',
                        },
                        {
                            dayIndex: 3,
                            time: '15:00',
                            platform: 'linkedin',
                            title: 'Post + 1er comentario',
                            status: 'Programado',
                        },
                        {
                            dayIndex: 4,
                            time: '11:00',
                            platform: 'youtube',
                            title: 'Short con portada',
                            status: 'En cola',
                        },
                    ],
                },
            },
        },
        audience: {
            eyebrow: 'Hecho para quienes publican cada semana',
            title: 'Tanto para tu perfil como para múltiples marcas',
            cards: [
                {
                    id: 'creators',
                    title: 'Creadores',
                    description:
                        'Multiplica alcance llevando tu video principal a Instagram, TikTok y YouTube Shorts sin repetir subidas manuales.',
                },
                {
                    id: 'managers',
                    title: 'Social media',
                    description:
                        'Gestiona calendarios, colas inteligentes y aprobaciones sin pasar el día copiando textos entre pestañas.',
                },
                {
                    id: 'agencies',
                    title: 'Agencias',
                    description:
                        'Separa cada cliente en su propio workspace con roles de equipo, notas internas e historial claro.',
                },
                {
                    id: 'founders',
                    title: 'Founders y equipos',
                    description:
                        'Mantén presencia constante en LinkedIn, X y Threads con el asistente de IA o tu agente por MCP.',
                },
            ],
        },
        workspaces: {
            eyebrow: 'Workspaces y colaboración',
            title: 'Tu operación social ordenada por marca',
            items: [
                {
                    id: 'isolated',
                    title: 'Un workspace aislado por cliente',
                    description:
                        'Canales, colas, ideas, medios e informes se mantienen separados por marca con roles de propietario, editor y lector.',
                },
                {
                    id: 'approvals',
                    title: 'Aprobación de posts y notas con @menciones',
                    description:
                        'Envía borradores a revisión antes de publicar. El equipo comenta directo en el post con @menciones y reacciones.',
                },
                {
                    id: 'ideas',
                    title: 'Tablero de ideas y fuentes RSS',
                    description:
                        'Organiza ideas por etapas visuales, importa novedades desde feeds RSS y convierte cada tarjeta en un post.',
                },
            ],
            preview: {
                isolated: [
                    {
                        name: 'Studio Sol',
                        scheduled: '12 programados esta semana',
                        role: 'Editor',
                    },
                    {
                        name: 'Café Aurora',
                        scheduled: '7 programados esta semana',
                        role: 'Revisión',
                    },
                    {
                        name: 'Norte Lab',
                        scheduled: '5 programados esta semana',
                        role: 'Propietario',
                    },
                ],
                approvals: {
                    postTitle: 'Carrusel: 3 aprendizajes del lanzamiento',
                    statusBadge: 'Listo para revisión',
                    author: 'Marina',
                    comment:
                        '@lucas ajusté el gancho de la portada y añadí el primer comentario en LinkedIn.',
                    approveButton: 'Aprobar para publicar',
                    approvedBadge: 'Aprobado y programado',
                },
                ideas: {
                    rssLabel: 'Feed RSS conectado',
                    cards: [
                        {
                            stage: 'Idea',
                            title: 'Comparativa de formatos cortos en 2026',
                            source: 'RSS Blog',
                        },
                        {
                            stage: 'Guion',
                            title: 'Recorrido rápido de programación MCP en Claude',
                            source: 'Equipo',
                        },
                        {
                            stage: 'Listo',
                            title: 'Checklist de portadas para Reels y Shorts',
                            source: 'Plantilla',
                        },
                    ],
                },
            },
        },
        features: {
            composer: {
                eyebrow: 'Compositor multi-red',
                title: 'Crea una vez y adapta cada detalle por red',
                description:
                    'Revisa la vista previa real de cada canal antes de programar. Personaliza textos, portadas y formatos sin perder ritmo.',
                bullets: [
                    'Vistas previas fieles por red con edición independiente',
                    'Primer comentario en Instagram y LinkedIn, y encuestas en X y Threads',
                    'Portadas personalizadas para Reels, TikTok y YouTube Shorts',
                    'Importa medios desde Canva, Unsplash, Giphy y Google Drive',
                ],
                visual: {
                    header: 'Nuevo post multi-red',
                    postMode: 'Post',
                    pollMode: 'Encuesta',
                    caption:
                        'Publicamos la nueva guía de contenido: 3 formatos cortos para mantener constancia cada semana.',
                    firstCommentLabel: 'Primer comentario (LinkedIn + IG)',
                    firstCommentText:
                        'Enlace al checklist completo fijado aquí en los comentarios.',
                    coverLabel: 'Portada personalizada: Reel y Shorts',
                    previewLabel: 'Vista previa en vivo',
                    mediaSources: 'Canva · Unsplash · Giphy · Drive',
                },
            },
            calendar: {
                eyebrow: 'Calendario, Tablero y Colas',
                title: 'Visualiza toda tu semana y programa en piloto automático',
                description:
                    'Alterna entre calendario semanal, mensual y tablero de publicación. Define colas con horarios recomendados por canal.',
                bullets: [
                    'Calendario visual semanal o mensual y tablero Kanban',
                    'Colas inteligentes con horarios fijos por canal conectado',
                    'Publicaciones recurrentes para series fijas y contenido perenne',
                    'Edita horarios y textos en segundos sin romper tu secuencia',
                ],
                visual: {
                    title: 'Calendario editorial',
                    calendarTab: 'Calendario',
                    boardTab: 'Tablero',
                    queueBadge: 'Cola inteligente',
                    recurringBadge: 'Recurrente',
                    columns: [
                        {
                            day: 'Lun 7',
                            items: [
                                {
                                    time: '09:00',
                                    platform: 'instagram',
                                    label: 'Carrusel guía',
                                    queued: true,
                                },
                                {
                                    time: '12:30',
                                    platform: 'x',
                                    label: 'Hilo breve',
                                },
                            ],
                        },
                        {
                            day: 'Mié 9',
                            items: [
                                {
                                    time: '10:00',
                                    platform: 'linkedin',
                                    label: 'Caso práctico',
                                    queued: true,
                                },
                                {
                                    time: '18:00',
                                    platform: 'tiktok',
                                    label: 'Clip estudio 30s',
                                },
                            ],
                        },
                        {
                            day: 'Vie 11',
                            items: [
                                {
                                    time: '11:00',
                                    platform: 'youtube',
                                    label: 'Short semanal',
                                    queued: true,
                                },
                                {
                                    time: '15:00',
                                    platform: 'telegram',
                                    label: 'Resumen canal',
                                },
                            ],
                        },
                    ],
                },
            },
            aiMcp: {
                eyebrow: 'IA nativa + Servidor MCP',
                title: 'Asistente en el editor y agentes de IA por MCP',
                description:
                    'Reescribe textos, ajusta el tono y genera texto alternativo en el editor, o conecta Claude y ChatGPT directo a tu workspace.',
                bullets: [
                    'Más de 70 herramientas MCP para borradores, programación, aprobaciones y métricas',
                    'Asistente en el compositor para acortar, ampliar o cambiar el tono',
                    'Generación de alt-text accesible e ideas de contenido al instante',
                ],
                visual: {
                    statusLabel: 'Conectado por MCP',
                    prompt: 'Crea 3 versiones más directas para LinkedIn y Threads y colócalas en los próximos horarios libres.',
                    toneChips: ['Acortar', 'Tono cercano', 'Alt-text IA'],
                    toolsCount: '70+ herramientas MCP',
                    resultBadge: '3 borradores listos en cola',
                    resultLines: [
                        'LinkedIn: gancho directo + 1er comentario',
                        'Threads: versión conversacional en 2 partes',
                        'Alt-text accesible generado para 2 imágenes',
                    ],
                },
            },
            repurposeInsights: {
                eyebrow: 'Reutilización e Insights',
                title: 'Reutiliza videos automáticamente y mide lo que funciona',
                description:
                    'Convierte videos publicados en nuevas entregas entre canales y revisa alcance, interacción, mejores posts y tu mapa de actividad.',
                bullets: [
                    'Reutilización automática de videos de Instagram y Facebook hacia otras redes',
                    'Activa, pausa o reanuda flujos de republicación cuando quieras',
                    'Panel de Insights con alcance, interacción, mejores posts y exportación',
                    'Mapa de calor de actividad para mantener tu constancia semanal',
                ],
                visual: {
                    repurposeTitle: 'Flujo de video automático',
                    repurposeStatus: 'Activo',
                    sourceLabel: 'Origen: Instagram Reels',
                    targetLabel: 'Destino: TikTok + YouTube Shorts',
                    metrics: [
                        { label: 'Alcance', value: '24,5k', delta: '+18%' },
                        { label: 'Interacción', value: '6,1%', delta: '+1,4%' },
                        { label: 'Seguidores', value: '+312', delta: '30d' },
                    ],
                    heatmapLabel: 'Mapa de actividad (últimas 4 semanas)',
                    heatmapLegendLow: 'Menos',
                    heatmapLegendHigh: 'Más',
                },
            },
        },
        faq: {
            eyebrow: 'Preguntas frecuentes',
            title: 'Respuestas claras antes de empezar',
            items: [
                {
                    question:
                        '¿Qué redes sociales están disponibles en ai.ther?',
                    answer: 'En el lanzamiento puedes conectar 9 redes en un mismo workspace: Instagram, Facebook, LinkedIn, X, TikTok, YouTube Shorts, Pinterest, Threads y Telegram.',
                },
                {
                    question:
                        '¿Cómo funciona el servidor MCP con Claude y ChatGPT?',
                    answer: 'Cada workspace incluye un servidor MCP con más de 70 herramientas. Al conectarlo, tu asistente puede consultar canales, crear borradores, programar posts, gestionar ideas y leer métricas.',
                },
                {
                    question:
                        '¿Puedo separar distintos clientes en una misma cuenta?',
                    answer: 'Sí. Puedes crear workspaces aislados para cada marca o cliente con canales, colas, tablero de ideas, aprobaciones y roles independientes.',
                },
                {
                    question: '¿ai.ther publica directo o puedo aprobar antes?',
                    answer: 'Tú eliges en cada publicación. Puedes publicar al instante, programar en el calendario, usar colas automáticas o pedir aprobación del equipo antes de salir.',
                },
                {
                    question:
                        '¿Cómo funciona la reutilización automática de videos?',
                    answer: 'Conectas un canal origen en Instagram o Facebook y eliges los destinos. ai.ther adapta textos y formatos automáticamente y puedes pausar o reanudar en cualquier momento.',
                },
                {
                    question: '¿Dónde veo los límites y precios de cada plan?',
                    answer: 'Todos los planes (Anjo, Querubim y Serafim) muestran sus límites de workspaces, miembros y créditos en la página de Precios, con opción mensual o anual.',
                },
            ],
        },
        finalCta: {
            title: '¿Listo para ordenar tu calendario social de una vez?',
            description:
                'Conecta tus redes, organiza tus workspaces y deja que la IA se encargue de la rutina mientras mantienes el control creativo.',
            primaryCta: 'Ver planes y empezar',
            secondaryCta: 'Iniciar sesión',
        },
        footer: {
            pricing: 'Precios',
            docs: 'Documentación',
            privacy: 'Privacidad',
            terms: 'Términos',
            cookies: 'Cookies',
        },
    },
};
