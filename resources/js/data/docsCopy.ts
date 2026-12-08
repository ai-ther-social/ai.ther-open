export interface DocsSectionCopy {
    id: string;
    label: string;
    title: string;
    intro: string;
    tone:
        | 'bg-candy-butter'
        | 'bg-candy-sky'
        | 'bg-candy-blush'
        | 'bg-candy-lavender'
        | 'bg-candy-mint'
        | 'bg-candy-peach';
    cards: Array<{
        title: string;
        body: string;
        bullets?: string[];
        note?: string;
    }>;
}

export interface DocsLocaleCopy {
    title: string;
    subtitle: string;
    backHome: string;
    pricingLink: string;
    openMcpSettings: string;
    navLabel: string;
    onThisPage: string;
    sections: DocsSectionCopy[];
}

export const docsCopy: Record<'pt-BR' | 'en' | 'es', DocsLocaleCopy> = {
    'pt-BR': {
        title: 'Central de ajuda',
        subtitle:
            'Guias diretos para conectar redes, agendar publicações, usar IA, configurar MCP e gerenciar sua conta.',
        backHome: 'Voltar ao início',
        pricingLink: 'Ver planos',
        openMcpSettings: 'Abrir configurações de MCP',
        navLabel: 'Seções da documentação',
        onThisPage: 'Nesta página',
        sections: [
            {
                id: 'comecando',
                label: 'Começando',
                title: 'Primeiros passos',
                intro: 'Organize cada marca no seu workspace, conecte suas redes e publique a partir de um único calendário.',
                tone: 'bg-candy-butter',
                cards: [
                    {
                        title: 'Workspaces e marcas',
                        body: 'Cada workspace reúne as contas sociais, biblioteca de mídia, etiquetas, assinaturas e histórico de uma marca ou cliente.',
                        bullets: [
                            'Troque de workspace pelo seletor no topo da barra lateral.',
                            'Assinatura, créditos e limites são da conta e compartilhados entre os workspaces do seu plano.',
                            'Proprietários podem convidar editores e viewers por workspace sem contar como editor.',
                        ],
                    },
                    {
                        title: 'Conectando redes sociais',
                        body: 'Acesse Canais na barra lateral e conecte Instagram, Facebook, LinkedIn, TikTok, X, Pinterest, Threads, YouTube ou Telegram.',
                        note: 'Na nuvem, cada workspace conecta uma identidade por rede social.',
                    },
                ],
            },
            {
                id: 'calendario',
                label: 'Calendário e agendamento',
                title: 'Calendário e agendamento',
                intro: 'Visualize a semana ou o mês inteiro, arraste rascunhos entre dias e acompanhe o status de cada publicação.',
                tone: 'bg-candy-sky',
                cards: [
                    {
                        title: 'Agendar, publicar agora ou salvar rascunho',
                        body: 'Todo post começa como rascunho até você definir data e horário ou disparar a publicação imediata.',
                        bullets: [
                            'Use a fila de horários por canal para preencher automaticamente os melhores slots da semana.',
                            'Filtre o calendário por canal, etiqueta ou status (rascunho, agendado, publicado, erro).',
                        ],
                    },
                    {
                        title: 'Aprovações e revisão',
                        body: 'Ative a revisão no workspace para que editores enviem rascunhos para aprovação antes do envio automático.',
                    },
                ],
            },
            {
                id: 'compositor',
                label: 'Compositor e mídia',
                title: 'Compositor e biblioteca de mídia',
                intro: 'Escreva uma vez e ajuste a versão de cada rede com prévia fiel antes de publicar.',
                tone: 'bg-candy-blush',
                cards: [
                    {
                        title: 'Versões por rede',
                        body: 'Personalize texto, hashtags, primeiro comentário, corte de imagem e tipo de conteúdo (Feed, Reels, Stories, Shorts, Carrossel) sem duplicar o post.',
                    },
                    {
                        title: 'Mídia, etiquetas e assinaturas',
                        body: 'Suba imagens, vídeos e PDFs para a biblioteca do workspace, importe do Google Drive/Photos, Canva, Unsplash ou Giphy, e salve assinaturas reutilizáveis.',
                    },
                ],
            },
            {
                id: 'automacoes',
                label: 'Automações',
                title: 'Automações e RSS',
                intro: 'Transforme feeds RSS, webhooks e rotinas recorrentes em rascunhos ou publicações agendadas.',
                tone: 'bg-candy-lavender',
                cards: [
                    {
                        title: 'Feeds RSS e gatilhos',
                        body: 'Conecte blogs, newsletters ou canais RSS para gerar posts automaticamente sempre que um novo item for publicado.',
                    },
                    {
                        title: 'Webhooks de saída',
                        body: 'Receba notificações em tempo real quando um post for publicado, falhar ou mudar de status, com assinatura HMAC verificável.',
                    },
                ],
            },
            {
                id: 'ia',
                label: 'IA',
                title: 'Criação com IA no contexto da marca',
                intro: 'Gere rascunhos, variações de legenda e ideias mantendo o tom de voz configurado no seu workspace.',
                tone: 'bg-candy-mint',
                cards: [
                    {
                        title: 'Assistente no compositor',
                        body: 'Peça reescritas, encurtamento para X, ganchos para Reels ou adaptação de tom diretamente dentro do editor de posts.',
                    },
                    {
                        title: 'Créditos de IA',
                        body: 'Os créditos de IA são compartilhados na conta e renovam mensalmente conforme o seu plano. Quando você usa seu próprio modelo via MCP externo, os créditos de IA do ai.ther não são consumidos.',
                    },
                ],
            },
            {
                id: 'mcp-api',
                label: 'MCP e API',
                title: 'Servidor MCP para agentes de IA',
                intro: 'Conecte Claude, ChatGPT, Cursor ou seu próprio agente ao workspace via Model Context Protocol com OAuth2.',
                tone: 'bg-candy-peach',
                cards: [
                    {
                        title: 'Como conectar via MCP',
                        body: 'Abra Configurações do workspace → MCP para copiar a URL do servidor e autorizar seu cliente com OAuth2.',
                        bullets: [
                            'Crie rascunhos, agende posts, liste canais e consulte a fila diretamente pelo seu assistente.',
                            'Todas as ações respeitam as permissões do seu papel no workspace (60 req/min por workspace).',
                        ],
                    },
                ],
            },
            {
                id: 'planos',
                label: 'Planos e cobrança',
                title: 'Planos, teste grátis e cobrança',
                intro: 'Assinatura simples por conta, com 7 dias grátis e cobrança mensal ou anual via Stripe.',
                tone: 'bg-candy-butter',
                cards: [
                    {
                        title: 'Escopo da assinatura e limites',
                        body: 'A assinatura, os créditos de IA, os créditos de publicação no X e o limite de conteúdos são da conta e compartilhados entre os workspaces do plano (Anjo: 1, Querubim: 3, Serafim: 10).',
                        bullets: [
                            'Upgrades entram em vigor imediatamente com cobrança proporcional.',
                            'Downgrades são agendados para o fim do ciclo atual se o uso estiver dentro dos novos limites.',
                            'No plano anual você economiza 2 meses e as cotas continuam renovando mensalmente.',
                        ],
                    },
                    {
                        title: 'Créditos de publicação no X/Twitter',
                        body: 'Apenas o X consome créditos de publicação (1 sem link, 15 com link). Com o defuse de links ativo, URLs são reescritas em formato não clicável para manter o post em 1 crédito.',
                    },
                ],
            },
            {
                id: 'problemas',
                label: 'Solução de problemas',
                title: 'Solução de problemas comuns',
                intro: 'Checklist rápido quando uma conexão expira ou uma publicação falha.',
                tone: 'bg-candy-blush',
                cards: [
                    {
                        title: 'Conta desconectada ou token expirado',
                        body: 'Redes como Instagram, Facebook, LinkedIn e TikTok exigem renovação periódica de permissão. Clique em Reconectar na página de Canais para restaurar o acesso sem perder posts agendados.',
                    },
                    {
                        title: 'Falha ao publicar mídia',
                        body: 'Verifique se o formato, proporção e duração do vídeo atendem às regras da rede selecionada. O compositor exibe alertas antes do agendamento sempre que um arquivo excede o limite.',
                    },
                ],
            },
        ],
    },
    en: {
        title: 'Help center',
        subtitle:
            'Step-by-step guides to connect networks, schedule posts, use AI, set up MCP, and manage your account.',
        backHome: 'Back to home',
        pricingLink: 'View plans',
        openMcpSettings: 'Open MCP settings',
        navLabel: 'Documentation sections',
        onThisPage: 'On this page',
        sections: [
            {
                id: 'comecando',
                label: 'Getting started',
                title: 'Getting started',
                intro: 'Organize each brand in its own workspace, connect your social channels, and publish from one calendar.',
                tone: 'bg-candy-butter',
                cards: [
                    {
                        title: 'Workspaces and brands',
                        body: 'Each workspace holds the connected social accounts, media library, labels, signatures, and post history for a single brand or client.',
                        bullets: [
                            'Switch workspaces anytime from the sidebar switcher.',
                            'Billing, credits, and monthly quotas are account-scoped and shared across the workspaces in your plan.',
                            'Account owners can invite editors and viewers per workspace without using an editor seat themselves.',
                        ],
                    },
                    {
                        title: 'Connecting social networks',
                        body: 'Open Channels in the sidebar to connect Instagram, Facebook, LinkedIn, TikTok, X, Pinterest, Threads, YouTube, or Telegram.',
                        note: 'On Cloud, each workspace connects one identity per social network.',
                    },
                ],
            },
            {
                id: 'calendario',
                label: 'Calendar & scheduling',
                title: 'Calendar and scheduling',
                intro: 'See the full week or month at a glance, drag drafts across days, and track every post status.',
                tone: 'bg-candy-sky',
                cards: [
                    {
                        title: 'Schedule, publish now, or save as draft',
                        body: 'Every post starts as a draft until you set a date and time or trigger immediate publishing.',
                        bullets: [
                            'Use per-channel posting schedules to fill your best weekly slots automatically.',
                            'Filter the calendar by channel, label, or status (draft, scheduled, published, failed).',
                        ],
                    },
                    {
                        title: 'Approvals and review',
                        body: 'Enable workspace approvals so editors submit drafts for review before anything publishes automatically.',
                    },
                ],
            },
            {
                id: 'compositor',
                label: 'Composer & media',
                title: 'Composer and media library',
                intro: 'Draft once and tailor per-network versions with accurate previews before publishing.',
                tone: 'bg-candy-blush',
                cards: [
                    {
                        title: 'Per-network versions',
                        body: 'Customize copy, hashtags, first comments, crop presets, and content types (Feed, Reels, Stories, Shorts, Carousel) without duplicating the post.',
                    },
                    {
                        title: 'Media, labels, and signatures',
                        body: 'Upload images, videos, and PDFs to your workspace library, import from Google Drive/Photos, Canva, Unsplash, or Giphy, and save reusable signatures.',
                    },
                ],
            },
            {
                id: 'automacoes',
                label: 'Automations',
                title: 'Automations and RSS',
                intro: 'Turn RSS feeds, webhooks, and recurring routines into scheduled drafts or published posts.',
                tone: 'bg-candy-lavender',
                cards: [
                    {
                        title: 'RSS feeds and triggers',
                        body: 'Connect blogs, newsletters, or RSS feeds to generate posts automatically whenever new items appear.',
                    },
                    {
                        title: 'Outbound webhooks',
                        body: 'Receive real-time events whenever a post is published, fails, or changes state, signed with HMAC.',
                    },
                ],
            },
            {
                id: 'ia',
                label: 'AI',
                title: 'Brand-aware AI creation',
                intro: 'Draft captions, variations, and content ideas grounded in your workspace voice.',
                tone: 'bg-candy-mint',
                cards: [
                    {
                        title: 'In-composer assistant',
                        body: 'Ask for rewrites, X-length tightening, Reels hooks, or tone adjustments right inside the post editor.',
                    },
                    {
                        title: 'AI credits',
                        body: 'AI credits are shared at the account level and renew monthly with your plan. Bringing your own LLM via MCP does not consume ai.ther AI credits.',
                    },
                ],
            },
            {
                id: 'mcp-api',
                label: 'MCP & API',
                title: 'MCP server for AI agents',
                intro: 'Connect Claude, ChatGPT, Cursor, or your own agent to your workspace over Model Context Protocol with OAuth2.',
                tone: 'bg-candy-peach',
                cards: [
                    {
                        title: 'Connecting over MCP',
                        body: 'Open Workspace Settings → MCP to copy the server URL and authorize your client via OAuth2.',
                        bullets: [
                            'Create drafts, schedule posts, list channels, and inspect queues directly from your assistant.',
                            'Every tool call enforces your workspace role permissions (60 req/min per workspace).',
                        ],
                    },
                ],
            },
            {
                id: 'planos',
                label: 'Plans & billing',
                title: 'Plans, free trial, and billing',
                intro: 'Straightforward account-level billing with a 7-day free trial and monthly or yearly Stripe plans.',
                tone: 'bg-candy-butter',
                cards: [
                    {
                        title: 'Subscription scope and limits',
                        body: 'Billing, AI credits, X publishing credits, and monthly content limits are account-scoped and shared across your workspaces (Anjo: 1, Querubim: 3, Serafim: 10).',
                        bullets: [
                            'Upgrades take effect immediately with proration.',
                            'Downgrades schedule for the end of the current cycle when usage fits the lower limits.',
                            'Annual billing saves 2 months while monthly quotas continue renewing every month.',
                        ],
                    },
                    {
                        title: 'X/Twitter publishing credits',
                        body: 'Only X consumes publishing credits (1 without a link, 15 with a link). With link defusing enabled, URLs are rewritten to a non-clickable form so posts stay at 1 credit.',
                    },
                ],
            },
            {
                id: 'problemas',
                label: 'Troubleshooting',
                title: 'Common troubleshooting',
                intro: 'Quick checks when a social connection expires or a post fails to publish.',
                tone: 'bg-candy-blush',
                cards: [
                    {
                        title: 'Disconnected channel or expired token',
                        body: 'Platforms such as Instagram, Facebook, LinkedIn, and TikTok periodically require re-authorization. Click Reconnect in Channels to restore access without losing scheduled posts.',
                    },
                    {
                        title: 'Media publishing errors',
                        body: 'Confirm that file format, aspect ratio, and video duration match the target network rules. The composer warns you before scheduling whenever an attachment exceeds limits.',
                    },
                ],
            },
        ],
    },
    es: {
        title: 'Centro de ayuda',
        subtitle:
            'Guías prácticas para conectar redes, programar publicaciones, usar IA, configurar MCP y gestionar tu cuenta.',
        backHome: 'Volver al inicio',
        pricingLink: 'Ver planes',
        openMcpSettings: 'Abrir ajustes de MCP',
        navLabel: 'Secciones de documentación',
        onThisPage: 'En esta página',
        sections: [
            {
                id: 'comecando',
                label: 'Primeros pasos',
                title: 'Primeros pasos',
                intro: 'Organiza cada marca en su propio workspace, conecta tus canales sociales y publica desde un solo calendario.',
                tone: 'bg-candy-butter',
                cards: [
                    {
                        title: 'Workspaces y marcas',
                        body: 'Cada workspace reúne las cuentas sociales, biblioteca de medios, etiquetas, firmas e historial de una marca o cliente.',
                        bullets: [
                            'Cambia de workspace en cualquier momento desde la barra lateral.',
                            'La suscripción, los créditos y las cuotas son a nivel de cuenta y se comparten entre los workspaces de tu plan.',
                            'El propietario puede invitar editores y viewers por workspace sin ocupar una plaza de editor.',
                        ],
                    },
                    {
                        title: 'Conectar redes sociales',
                        body: 'Abre Canales en la barra lateral para conectar Instagram, Facebook, LinkedIn, TikTok, X, Pinterest, Threads, YouTube o Telegram.',
                        note: 'En la nube, cada workspace conecta una identidad por red social.',
                    },
                ],
            },
            {
                id: 'calendario',
                label: 'Calendario y agenda',
                title: 'Calendario y programación',
                intro: 'Visualiza la semana o el mes completo, arrastra borradores entre días y sigue el estado de cada publicación.',
                tone: 'bg-candy-sky',
                cards: [
                    {
                        title: 'Programar, publicar ahora o guardar borrador',
                        body: 'Cada publicación empieza como borrador hasta que eliges fecha y hora o publicas de inmediato.',
                        bullets: [
                            'Usa los horarios de publicación por canal para llenar automáticamente tus mejores franjas.',
                            'Filtra el calendario por canal, etiqueta o estado (borrador, programado, publicado, error).',
                        ],
                    },
                    {
                        title: 'Aprobaciones y revisión',
                        body: 'Activa la aprobación del workspace para que los editores envíen borradores a revisión antes del envío automático.',
                    },
                ],
            },
            {
                id: 'compositor',
                label: 'Compositor y medios',
                title: 'Compositor y biblioteca de medios',
                intro: 'Escribe una vez y adapta la versión de cada red con vista previa fiel antes de publicar.',
                tone: 'bg-candy-blush',
                cards: [
                    {
                        title: 'Versiones por red',
                        body: 'Personaliza texto, hashtags, primer comentario, recorte de imagen y formato (Feed, Reels, Stories, Shorts, Carrusel) sin duplicar la publicación.',
                    },
                    {
                        title: 'Medios, etiquetas y firmas',
                        body: 'Sube imágenes, videos y PDFs a tu biblioteca, importa desde Google Drive/Photos, Canva, Unsplash o Giphy, y guarda firmas reutilizables.',
                    },
                ],
            },
            {
                id: 'automacoes',
                label: 'Automatizaciones',
                title: 'Automatizaciones y RSS',
                intro: 'Convierte feeds RSS, webhooks y rutinas recurrentes en borradores o publicaciones programadas.',
                tone: 'bg-candy-lavender',
                cards: [
                    {
                        title: 'Feeds RSS y disparadores',
                        body: 'Conecta blogs, newsletters o canales RSS para generar publicaciones automáticamente con cada nuevo elemento.',
                    },
                    {
                        title: 'Webhooks salientes',
                        body: 'Recibe eventos en tiempo real cuando una publicación se envía, falla o cambia de estado, con firma HMAC.',
                    },
                ],
            },
            {
                id: 'ia',
                label: 'IA',
                title: 'Creación con IA en contexto de marca',
                intro: 'Genera borradores, variaciones de texto e ideas manteniendo el tono configurado en tu workspace.',
                tone: 'bg-candy-mint',
                cards: [
                    {
                        title: 'Asistente en el compositor',
                        body: 'Pide reescrituras, resúmenes para X, ganchos para Reels o ajustes de tono directamente en el editor.',
                    },
                    {
                        title: 'Créditos de IA',
                        body: 'Los créditos de IA se comparten en la cuenta y se renuevan cada mes según tu plan. Usar tu propio modelo vía MCP externo no consume créditos de IA de ai.ther.',
                    },
                ],
            },
            {
                id: 'mcp-api',
                label: 'MCP y API',
                title: 'Servidor MCP para agentes de IA',
                intro: 'Conecta Claude, ChatGPT, Cursor o tu propio agente al workspace mediante Model Context Protocol con OAuth2.',
                tone: 'bg-candy-peach',
                cards: [
                    {
                        title: 'Cómo conectar vía MCP',
                        body: 'Abre Ajustes del workspace → MCP para copiar la URL del servidor y autorizar tu cliente con OAuth2.',
                        bullets: [
                            'Crea borradores, programa publicaciones, lista canales y consulta la cola desde tu asistente.',
                            'Cada acción respeta los permisos de tu rol en el workspace (60 req/min por workspace).',
                        ],
                    },
                ],
            },
            {
                id: 'planos',
                label: 'Planes y facturación',
                title: 'Planes, prueba gratis y facturación',
                intro: 'Suscripción clara a nivel de cuenta, con 7 días gratis y facturación mensual o anual vía Stripe.',
                tone: 'bg-candy-butter',
                cards: [
                    {
                        title: 'Alcance de la suscripción y límites',
                        body: 'La suscripción, los créditos de IA, los créditos de publicación en X y el límite de contenidos son de la cuenta y se comparten entre los workspaces del plan (Anjo: 1, Querubim: 3, Serafim: 10).',
                        bullets: [
                            'Los upgrades se aplican de inmediato con prorrateo.',
                            'Los downgrades se programan para el fin del ciclo actual si tu uso encaja en los nuevos límites.',
                            'El plan anual ahorra 2 meses y mantiene la renovación mensual de cuotas.',
                        ],
                    },
                    {
                        title: 'Créditos de publicación en X/Twitter',
                        body: 'Solo X consume créditos de publicación (1 sin enlace, 15 con enlace). Con el defuse activo, las URLs se reescriben en formato no clicable para mantener cada publicación en 1 crédito.',
                    },
                ],
            },
            {
                id: 'problemas',
                label: 'Solución de problemas',
                title: 'Solución de problemas comunes',
                intro: 'Comprobaciones rápidas cuando caduca una conexión o falla una publicación.',
                tone: 'bg-candy-blush',
                cards: [
                    {
                        title: 'Canal desconectado o token expirado',
                        body: 'Redes como Instagram, Facebook, LinkedIn y TikTok requieren reautorización periódica. Haz clic en Reconectar en Canales para restaurar el acceso sin perder publicaciones programadas.',
                    },
                    {
                        title: 'Error al publicar medios',
                        body: 'Comprueba que el formato, la relación de aspecto y la duración del video cumplan las reglas de la red elegida. El compositor avisa antes de programar si un archivo supera los límites.',
                    },
                ],
            },
        ],
    },
};
