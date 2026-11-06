<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    IconAlertTriangle,
    IconArrowLeft,
    IconBolt,
    IconBook,
    IconCalendarEvent,
    IconCheck,
    IconChevronRight,
    IconClock,
    IconCoins,
    IconCreditCard,
    IconHistory,
    IconLifebuoy,
    IconList,
    IconPhoto,
    IconPlayerPlay,
    IconPlugConnected,
    IconRefresh,
    IconRobot,
    IconRocket,
    IconSettings,
    IconShieldLock,
    IconSparkles,
    IconUpload,
    IconUsers,
    IconVariable,
    IconWallet,
    IconWorld,
} from '@tabler/icons-vue';
import type { Component } from 'vue';
import { onBeforeUnmount, onMounted, ref } from 'vue';

import AitherBrandLink from '@/components/AitherBrandLink.vue';import { index as mcpSettings } from '@/routes/app/mcp';

interface HelpSection {
    id: string;
    label: string;
    icon: Component;
}

const sections: HelpSection[] = [
    { id: 'comecando', label: 'Começando', icon: IconRocket },
    {
        id: 'calendario',
        label: 'Calendário e agendamento',
        icon: IconCalendarEvent,
    },
    { id: 'compositor', label: 'Compositor e mídia', icon: IconPhoto },
    { id: 'automacoes', label: 'Automações', icon: IconBolt },
    { id: 'ia', label: 'IA', icon: IconRobot },
    { id: 'mcp-api', label: 'MCP e API', icon: IconPlugConnected },
    { id: 'planos', label: 'Planos e cobrança', icon: IconCreditCard },
    { id: 'problemas', label: 'Solução de problemas', icon: IconAlertTriangle },
];

const card = 'rounded-2xl border-2 border-foreground bg-card p-5 shadow-2xs';

const expr = {
    braces: '{{',
    triggerPost: '{{ trigger.post }}',
    variable: '{{ variables.CHAVE }}',
    now: '{{ now }}',
    trigger: '{{ trigger.* }}',
    fetched: '{{ fetched.* }}',
    generated: '{{ generated.* }}',
};

const activeSection = ref<string>(sections[0].id);
const page = usePage();
let observer: IntersectionObserver | null = null;

const scrollToSection = (id: string, updateUrl = true): void => {
    const el = document.getElementById(id);
    if (!el) {
        return;
    }

    activeSection.value = id;

    if (updateUrl && window.history.replaceState) {
        window.history.replaceState(null, '', `#${id}`);
    }

    el.scrollIntoView({ behavior: 'smooth', block: 'start' });
};

onMounted(() => {
    const url = new URL(page.url, window.location.origin);
    const requested =
        url.searchParams.get('section') ??
        window.location.hash.replace(/^#/, '');

    if (requested && document.getElementById(requested)) {
        window.requestAnimationFrame(() => scrollToSection(requested));
    }

    observer = new IntersectionObserver(
        (entries) => {
            const visible = entries
                .filter((entry) => entry.isIntersecting)
                .sort(
                    (a, b) =>
                        a.boundingClientRect.top - b.boundingClientRect.top,
                )[0];

            if (visible?.target.id) {
                activeSection.value = visible.target.id;
            }
        },
        { rootMargin: '-96px 0px -55% 0px', threshold: 0 },
    );

    sections.forEach((section) => {
        const el = document.getElementById(section.id);
        if (el) {
            observer?.observe(el);
        }
    });
});

onBeforeUnmount(() => observer?.disconnect());
</script>

<template>
    <div class="min-h-svh bg-background text-foreground">

        <header class="border-b-2 border-foreground bg-card">
            <div
                class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-6 py-5"
            >
                <AitherBrandLink image-class="text-[1.55rem]" />
                <Link
                    :href="mcpSettings.url()"
                    class="inline-flex items-center gap-2 text-sm font-bold underline decoration-2 underline-offset-4 hover:opacity-70"
                >
                    <IconArrowLeft class="size-4" />
                    Configurar MCP
                </Link>
            </div>
        </header>

        <div class="mx-auto flex max-w-6xl gap-10 px-6 py-12 md:py-16">
            <aside class="hidden w-64 shrink-0 lg:block">
                <nav class="sticky top-8 space-y-1" aria-label="Índice">
                    <p
                        class="mb-3 flex items-center gap-2 text-xs font-black tracking-widest text-foreground/50 uppercase"
                    >
                        <IconBook class="size-4" />
                        Nesta página
                    </p>
                    <button
                        v-for="section in sections"
                        :key="section.id"
                        type="button"
                        class="flex w-full items-center gap-2 rounded-xl border-2 px-3 py-2 text-left text-sm font-bold transition-colors"
                        :class="
                            activeSection === section.id
                                ? 'border-foreground bg-foreground text-background shadow-2xs'
                                : 'border-transparent hover:border-foreground/20 hover:bg-muted'
                        "
                        @click="scrollToSection(section.id)"
                    >
                        <component :is="section.icon" class="size-4 shrink-0" />
                        <span class="truncate">{{ section.label }}</span>
                    </button>
                </nav>
            </aside>

            <main class="flex min-w-0 flex-1 flex-col gap-14">
                <section class="max-w-3xl space-y-5">
                    <div
                        class="inline-flex items-center gap-2 rounded-full border-2 border-foreground bg-violet-200 px-3 py-1 text-xs font-black tracking-widest uppercase shadow-2xs"
                    >
                        <IconBolt class="size-4" />
                        Central de ajuda
                    </div>
                    <h1 class="text-4xl font-black tracking-tight sm:text-5xl">
                        Como o ai.ther funciona
                    </h1>
                    <p
                        class="max-w-2xl text-lg leading-relaxed text-foreground/70"
                    >
                        Guias rápidos para conectar suas redes, agendar
                        conteúdo, montar automações, usar IA e integrar
                        assistentes via MCP.
                    </p>
                </section>

                <nav class="flex flex-wrap gap-2 lg:hidden" aria-label="Índice">
                    <button
                        v-for="section in sections"
                        :key="section.id"
                        type="button"
                        class="inline-flex items-center gap-2 rounded-full border-2 border-foreground bg-card px-3 py-1.5 text-xs font-bold shadow-2xs"
                        :class="
                            activeSection === section.id
                                ? 'bg-foreground text-background'
                                : ''
                        "
                        @click="scrollToSection(section.id)"
                    >
                        <component :is="section.icon" class="size-3.5" />
                        {{ section.label }}
                    </button>
                </nav>

                <!-- Começando -->
                <section id="comecando" class="scroll-mt-8 space-y-5">
                    <div class="flex items-center gap-3">
                        <div
                            class="flex size-11 items-center justify-center rounded-xl border-2 border-foreground bg-violet-200 shadow-2xs"
                        >
                            <IconRocket class="size-5" />
                        </div>
                        <div>
                            <p
                                class="text-xs font-black tracking-widest text-foreground/50 uppercase"
                            >
                                01
                            </p>
                            <h2 class="text-3xl font-black tracking-tight">
                                Começando
                            </h2>
                        </div>
                    </div>

                    <div class="grid gap-5 md:grid-cols-2">
                        <article :class="card">
                            <h3 class="mb-2 text-lg font-bold">
                                Criar sua conta
                            </h3>
                            <p
                                class="text-sm leading-relaxed text-foreground/70"
                            >
                                Crie a conta, escolha um plano e conclua o
                                Checkout. Quando o cartão é exigido, o acesso é
                                liberado ao terminar o Checkout e você entra no
                                período de teste anunciado.
                            </p>
                        </article>

                        <article :class="card">
                            <h3 class="mb-2 text-lg font-bold">Workspaces</h3>
                            <p
                                class="text-sm leading-relaxed text-foreground/70"
                            >
                                Um workspace reúne contas sociais, posts,
                                automações, mídia e membros. Você pode ter
                                vários e alternar pelo menu do topo. Assinatura,
                                créditos e limites são por workspace.
                            </p>
                        </article>

                        <article :class="[card, 'md:col-span-2']">
                            <h3
                                class="mb-2 flex items-center gap-2 text-lg font-bold"
                            >
                                <IconPlugConnected class="size-5" />
                                Conectar contas sociais
                            </h3>
                            <ul
                                class="space-y-2 text-sm leading-relaxed text-foreground/70"
                            >
                                <li class="flex items-start gap-2">
                                    <IconCheck class="mt-0.5 size-4 shrink-0" />
                                    Abra
                                    <strong>Configurações → Canais</strong>,
                                    escolha a rede e conclua o login OAuth no
                                    provedor.
                                </li>
                                <li class="flex items-start gap-2">
                                    <IconCheck class="mt-0.5 size-4 shrink-0" />
                                    <span>
                                        <strong>Reconexão:</strong> se o token
                                        expirar ou for revogado, o cartão da
                                        conta fica marcado para reconectar.
                                        Clique e refaça o login. Reconectar o
                                        mesmo perfil atualiza a conta existente
                                        em vez de duplicá-la.
                                    </span>
                                </li>
                                <li class="flex items-start gap-2">
                                    <IconCheck class="mt-0.5 size-4 shrink-0" />
                                    Dependendo da configuração do servidor, você
                                    pode conectar mais de uma conta por rede.
                                </li>
                            </ul>
                        </article>
                    </div>
                </section>

                <!-- Calendário e agendamento -->
                <section id="calendario" class="scroll-mt-8 space-y-5">
                    <div class="flex items-center gap-3">
                        <div
                            class="flex size-11 items-center justify-center rounded-xl border-2 border-foreground bg-sky-200 shadow-2xs"
                        >
                            <IconCalendarEvent class="size-5" />
                        </div>
                        <div>
                            <p
                                class="text-xs font-black tracking-widest text-foreground/50 uppercase"
                            >
                                02
                            </p>
                            <h2 class="text-3xl font-black tracking-tight">
                                Calendário e agendamento
                            </h2>
                        </div>
                    </div>

                    <div class="grid gap-5 md:grid-cols-2">
                        <article :class="card">
                            <h3 class="mb-2 text-lg font-bold">
                                Criar, agendar e editar
                            </h3>
                            <p
                                class="text-sm leading-relaxed text-foreground/70"
                            >
                                Use as visões de dia, semana e mês. Clique em um
                                dia para criar um post já com a data preenchida,
                                ou abra um post existente para editar o conteúdo
                                e reagendar.
                            </p>
                        </article>

                        <article :class="card">
                            <h3
                                class="mb-2 flex items-center gap-2 text-lg font-bold"
                            >
                                <IconClock class="size-5" />
                                Fuso horário
                            </h3>
                            <p
                                class="text-sm leading-relaxed text-foreground/70"
                            >
                                Os horários são exibidos e agendados no fuso
                                configurado para você. Escolha a hora e o fuso
                                ao agendar: o horário de referência permanece o
                                mesmo independentemente do dispositivo usado.
                            </p>
                        </article>

                        <article :class="card">
                            <h3 class="mb-2 text-lg font-bold">
                                Status do post
                            </h3>
                            <ul
                                class="space-y-2 text-sm leading-relaxed text-foreground/70"
                            >
                                <li>
                                    <strong>Rascunho:</strong> ainda não vai
                                    publicar.
                                </li>
                                <li>
                                    <strong>Agendado:</strong> será publicado no
                                    horário escolhido.
                                </li>
                                <li>
                                    <strong>Publicado:</strong> já foi enviado
                                    para a rede.
                                </li>
                                <li>
                                    <strong>Em risco:</strong> agendado para
                                    breve e com pendências (ex.: conta
                                    desconectada). Resolva antes do disparo.
                                </li>
                                <li>
                                    <strong>Falhou:</strong> a rede recusou o
                                    envio. Veja o erro no post.
                                </li>
                            </ul>
                        </article>

                        <article :class="card">
                            <h3 class="mb-2 text-lg font-bold">
                                Duplicar e publicar
                            </h3>
                            <p
                                class="text-sm leading-relaxed text-foreground/70"
                            >
                                No menu do post, <strong>duplicar</strong> cria
                                uma cópia em rascunho reaproveitando texto,
                                mídia e versões por rede. Você também pode
                                publicar imediatamente em vez de agendar.
                            </p>
                        </article>
                    </div>
                </section>

                <!-- Compositor e mídia -->
                <section id="compositor" class="scroll-mt-8 space-y-5">
                    <div class="flex items-center gap-3">
                        <div
                            class="flex size-11 items-center justify-center rounded-xl border-2 border-foreground bg-amber-200 shadow-2xs"
                        >
                            <IconPhoto class="size-5" />
                        </div>
                        <div>
                            <p
                                class="text-xs font-black tracking-widest text-foreground/50 uppercase"
                            >
                                03
                            </p>
                            <h2 class="text-3xl font-black tracking-tight">
                                Compositor e mídia
                            </h2>
                        </div>
                    </div>

                    <div class="grid gap-5 md:grid-cols-2">
                        <article :class="card">
                            <h3 class="mb-2 text-lg font-bold">
                                Versões por rede
                            </h3>
                            <p
                                class="text-sm leading-relaxed text-foreground/70"
                            >
                                Cada rede tem sua própria versão de texto. Edite
                                por aba de plataforma e veja a prévia de como o
                                post aparece em cada rede antes de publicar.
                            </p>
                        </article>

                        <article :class="card">
                            <h3 class="mb-2 text-lg font-bold">
                                Limites por plataforma
                            </h3>
                            <p
                                class="text-sm leading-relaxed text-foreground/70"
                            >
                                Cada rede tem limites de caracteres e de mídia.
                                O contador mede exatamente o que será enviado —
                                inclusive ajustes automáticos de formato. Posts
                                acima do limite não são salvos.
                            </p>
                        </article>

                        <article :class="card">
                            <h3
                                class="mb-2 flex items-center gap-2 text-lg font-bold"
                            >
                                <IconUpload class="size-5" />
                                Upload de mídia
                            </h3>
                            <p
                                class="text-sm leading-relaxed text-foreground/70"
                            >
                                Arraste arquivos ou selecione do dispositivo.
                                Imagens, vídeos e carrosséis são suportados
                                conforme as capacidades de cada rede.
                            </p>
                        </article>

                        <article :class="card">
                            <h3 class="mb-2 text-lg font-bold">
                                Alt text e acessibilidade
                            </h3>
                            <p
                                class="text-sm leading-relaxed text-foreground/70"
                            >
                                Descreva o conteúdo das imagens no campo de
                                texto alternativo. Ajuda na acessibilidade e é
                                exigido por algumas redes.
                            </p>
                        </article>
                    </div>
                </section>

                <!-- Automações -->
                <section id="automacoes" class="scroll-mt-8 space-y-5">
                    <div class="flex items-center gap-3">
                        <div
                            class="flex size-11 items-center justify-center rounded-xl border-2 border-foreground bg-emerald-200 shadow-2xs"
                        >
                            <IconBolt class="size-5" />
                        </div>
                        <div>
                            <p
                                class="text-xs font-black tracking-widest text-foreground/50 uppercase"
                            >
                                04
                            </p>
                            <h2 class="text-3xl font-black tracking-tight">
                                Automações
                            </h2>
                        </div>
                    </div>

                    <div
                        class="rounded-2xl border-2 border-foreground bg-emerald-50 p-5 shadow-2xs"
                    >
                        <h3 class="mb-2 text-lg font-bold">
                            O que é um workflow
                        </h3>
                        <p class="text-sm leading-relaxed text-foreground/75">
                            Um workflow é um grafo de nós que roda do gatilho
                            até o fim. Ele publica conteúdo no piloto
                            automático: o gatilho dispara, os nós intermediários
                            buscam ou geram dados, e o nó de publicação envia o
                            post. Cada automação tem
                            <strong>exatamente um gatilho</strong>, que precisa
                            estar conectado a pelo menos um nó, e o grafo não
                            pode conter ciclos.
                        </p>
                    </div>

                    <div class="grid gap-5 lg:grid-cols-2">
                        <article :class="card">
                            <h3
                                class="mb-3 flex items-center gap-2 text-lg font-bold"
                            >
                                <IconClock class="size-5" />
                                Gatilhos
                            </h3>
                            <ul
                                class="space-y-3 text-sm leading-relaxed text-foreground/70"
                            >
                                <li>
                                    <strong>Agendado (schedule):</strong> roda
                                    em um intervalo de minutos, horas, dias,
                                    semanas ou meses, com dia da semana ou dia
                                    do mês, hora, minuto e fuso.
                                </li>
                                <li>
                                    <strong>Quando um post é publicado:</strong>
                                    dispara a partir de um post do workspace. O
                                    post fica disponível em
                                    <code
                                        class="rounded bg-muted px-1.5 py-0.5 font-mono text-xs"
                                        >{{ expr.triggerPost }}</code
                                    >.
                                </li>
                                <li>
                                    <strong>Quando um post é agendado:</strong>
                                    o mesmo, mas no momento do agendamento.
                                </li>
                                <li>
                                    <strong>Webhook:</strong> o nó de webhook é
                                    uma saída — envia dados do workflow para uma
                                    URL externa.
                                </li>
                            </ul>
                        </article>

                        <article :class="card">
                            <h3
                                class="mb-3 flex items-center gap-2 text-lg font-bold"
                            >
                                <IconList class="size-5" />
                                Nós de ação
                            </h3>
                            <ul
                                class="space-y-2 text-sm leading-relaxed text-foreground/70"
                            >
                                <li>
                                    <strong>Generate:</strong> gera conteúdo com
                                    IA para as contas escolhidas.
                                </li>
                                <li>
                                    <strong>Delay:</strong> espera minutos,
                                    horas ou dias.
                                </li>
                                <li>
                                    <strong>Condition:</strong> ramifica com
                                    operadores (contém, igual, regex,
                                    maior/menor).
                                </li>
                                <li>
                                    <strong>Publish:</strong> publica, agenda
                                    (offset em minutos a partir do gatilho) ou
                                    salva como rascunho.
                                </li>
                                <li>
                                    <strong>Fetch RSS:</strong> busca um feed,
                                    com marca d'água para não repetir itens
                                    antigos.
                                </li>
                                <li>
                                    <strong>HTTP request:</strong> consulta APIs
                                    com autenticação, paginação e deduplicação
                                    por chave/data.
                                </li>
                                <li>
                                    <strong>Webhook:</strong> envia uma
                                    requisição HTTP de saída.
                                </li>
                                <li><strong>End:</strong> encerra o fluxo.</li>
                            </ul>
                        </article>

                        <article :class="[card, 'lg:col-span-2']">
                            <h3
                                class="mb-3 flex items-center gap-2 text-lg font-bold"
                            >
                                <IconVariable class="size-5" />
                                Variáveis e expressões
                            </h3>
                            <p
                                class="mb-3 text-sm leading-relaxed text-foreground/70"
                            >
                                Digite
                                <code
                                    class="rounded bg-muted px-1.5 py-0.5 font-mono text-xs"
                                    >{{ expr.braces }}</code
                                >
                                em qualquer campo de texto para inserir dados de
                                etapas anteriores. As expressões mais comuns:
                            </p>
                            <ul
                                class="grid gap-2 text-sm leading-relaxed text-foreground/70 sm:grid-cols-2"
                            >
                                <li>
                                    <code
                                        class="rounded bg-muted px-1.5 py-0.5 font-mono text-xs"
                                        >{{ expr.variable }}</code
                                    >
                                    — variável do workflow (armazenada
                                    criptografada).
                                </li>
                                <li>
                                    <code
                                        class="rounded bg-muted px-1.5 py-0.5 font-mono text-xs"
                                        >{{ expr.now }}</code
                                    >
                                    — data e hora atuais.
                                </li>
                                <li>
                                    <code
                                        class="rounded bg-muted px-1.5 py-0.5 font-mono text-xs"
                                        >{{ expr.trigger }}</code
                                    >
                                    — dados do post que disparou.
                                </li>
                                <li>
                                    <code
                                        class="rounded bg-muted px-1.5 py-0.5 font-mono text-xs"
                                        >{{ expr.fetched }}</code
                                    >
                                    — item vindo do RSS ou HTTP.
                                </li>
                                <li>
                                    <code
                                        class="rounded bg-muted px-1.5 py-0.5 font-mono text-xs"
                                        >{{ expr.generated }}</code
                                    >
                                    — conteúdo gerado pela IA.
                                </li>
                            </ul>
                        </article>

                        <article :class="card">
                            <h3
                                class="mb-3 flex items-center gap-2 text-lg font-bold"
                            >
                                <IconPlayerPlay class="size-5" />
                                Teste e dry-run
                            </h3>
                            <p
                                class="text-sm leading-relaxed text-foreground/70"
                            >
                                A aba <strong>Testar</strong> executa o fluxo
                                inteiro com um payload sintético, sem esperar o
                                horário real. O badge <strong>Dry run</strong>
                                indica execução simulada. A opção
                                <strong>Com dados reais</strong> roda de
                                verdade: publica posts e dispara efeitos
                                externos.
                            </p>
                        </article>

                        <article :class="card">
                            <h3
                                class="mb-3 flex items-center gap-2 text-lg font-bold"
                            >
                                <IconHistory class="size-5" />
                                Histórico e execuções
                            </h3>
                            <p
                                class="text-sm leading-relaxed text-foreground/70"
                            >
                                A aba <strong>Invocações</strong> lista cada
                                execução com status (pendente, executando,
                                aguardando, concluído, falhou, cancelado),
                                duração e último passo. Copie o Run ID para
                                investigar. Runs com falha podem ser
                                reprocessados.
                            </p>
                        </article>

                        <article :class="[card, 'lg:col-span-2']">
                            <h3
                                class="mb-3 flex items-center gap-2 text-lg font-bold"
                            >
                                <IconShieldLock class="size-5" />
                                Boas práticas e limites
                            </h3>
                            <ul
                                class="grid gap-2 text-sm leading-relaxed text-foreground/70 md:grid-cols-2"
                            >
                                <li class="flex items-start gap-2">
                                    <IconCheck class="mt-0.5 size-4 shrink-0" />
                                    Comece com um dry-run antes de ativar.
                                </li>
                                <li class="flex items-start gap-2">
                                    <IconCheck class="mt-0.5 size-4 shrink-0" />
                                    Use Condition para filtrar antes de
                                    publicar.
                                </li>
                                <li class="flex items-start gap-2">
                                    <IconCheck class="mt-0.5 size-4 shrink-0" />
                                    Em RSS/HTTP, configure chave ou data para
                                    deduplicar.
                                </li>
                                <li class="flex items-start gap-2">
                                    <IconCheck class="mt-0.5 size-4 shrink-0" />
                                    URLs privadas ou inalcançáveis são
                                    bloqueadas.
                                </li>
                                <li class="flex items-start gap-2">
                                    <IconCheck class="mt-0.5 size-4 shrink-0" />
                                    O gatilho é único, obrigatório e não pode
                                    ser removido.
                                </li>
                                <li class="flex items-start gap-2">
                                    <IconCheck class="mt-0.5 size-4 shrink-0" />
                                    Ative a automação para que ela comece a
                                    rodar.
                                </li>
                            </ul>
                        </article>
                    </div>
                </section>

                <!-- IA -->
                <section id="ia" class="scroll-mt-8 space-y-5">
                    <div class="flex items-center gap-3">
                        <div
                            class="flex size-11 items-center justify-center rounded-xl border-2 border-foreground bg-fuchsia-200 shadow-2xs"
                        >
                            <IconRobot class="size-5" />
                        </div>
                        <div>
                            <p
                                class="text-xs font-black tracking-widest text-foreground/50 uppercase"
                            >
                                05
                            </p>
                            <h2 class="text-3xl font-black tracking-tight">
                                IA
                            </h2>
                        </div>
                    </div>

                    <div class="grid gap-5 md:grid-cols-2">
                        <article :class="card">
                            <h3
                                class="mb-2 flex items-center gap-2 text-lg font-bold"
                            >
                                <IconSparkles class="size-5" />
                                Créditos
                            </h3>
                            <p
                                class="text-sm leading-relaxed text-foreground/70"
                            >
                                Recursos de IA debitam créditos, que resetam no
                                primeiro dia de cada mês. Uma imagem gerada
                                consome cerca de 15 créditos. Sem créditos, a
                                criação manual de posts continua disponível.
                            </p>
                        </article>

                        <article :class="card">
                            <h3 class="mb-2 text-lg font-bold">
                                Geração de texto
                            </h3>
                            <p
                                class="text-sm leading-relaxed text-foreground/70"
                            >
                                O assistente gera rascunhos por rede a partir de
                                um prompt ou de um item de RSS/HTTP. Você pode
                                aplicar o tom da marca ou manter uma curadoria
                                neutra para conteúdo de terceiros.
                            </p>
                        </article>

                        <article :class="card">
                            <h3 class="mb-2 text-lg font-bold">
                                Geração de imagem
                            </h3>
                            <p
                                class="text-sm leading-relaxed text-foreground/70"
                            >
                                Informe o número de imagens: 0 gera só texto, 1
                                gera imagem única e 2 ou mais geram um
                                carrossel. As cores e a identidade da marca
                                podem orientar o resultado.
                            </p>
                        </article>

                        <article :class="card">
                            <h3
                                class="mb-2 flex items-center gap-2 text-lg font-bold"
                            >
                                <IconRefresh class="size-5" />
                                Revisão
                            </h3>
                            <p
                                class="text-sm leading-relaxed text-foreground/70"
                            >
                                A IA é um ponto de partida. Revise a versão de
                                cada rede antes de publicar: ajuste o texto,
                                confirme mídia e corrija eventuais imprecisões.
                            </p>
                        </article>
                    </div>
                </section>

                <!-- MCP e API -->
                <section id="mcp-api" class="scroll-mt-8 space-y-5">
                    <div class="flex items-center gap-3">
                        <div
                            class="flex size-11 items-center justify-center rounded-xl border-2 border-foreground bg-cyan-200 shadow-2xs"
                        >
                            <IconPlugConnected class="size-5" />
                        </div>
                        <div>
                            <p
                                class="text-xs font-black tracking-widest text-foreground/50 uppercase"
                            >
                                06
                            </p>
                            <h2 class="text-3xl font-black tracking-tight">
                                MCP e API
                            </h2>
                        </div>
                    </div>

                    <div class="grid gap-5 lg:grid-cols-[1.1fr_0.9fr]">
                        <div class="space-y-5">
                            <article :class="card">
                                <h3 class="mb-2 text-lg font-bold">
                                    Conectar um agente MCP
                                </h3>
                                <ol
                                    class="space-y-2 text-sm leading-relaxed text-foreground/70"
                                >
                                    <li class="flex items-start gap-2">
                                        <IconChevronRight
                                            class="mt-0.5 size-4 shrink-0"
                                        />
                                        Em
                                        <strong
                                            >Configurações → Workspace →
                                            MCP</strong
                                        >, copie a URL do servidor.
                                    </li>
                                    <li class="flex items-start gap-2">
                                        <IconChevronRight
                                            class="mt-0.5 size-4 shrink-0"
                                        />
                                        No seu assistente (Claude, ChatGPT,
                                        Cursor, VS Code, Claude Code e outros),
                                        adicione o servidor remoto colando a
                                        URL.
                                    </li>
                                    <li class="flex items-start gap-2">
                                        <IconChevronRight
                                            class="mt-0.5 size-4 shrink-0"
                                        />
                                        Conclua o login no navegador e selecione
                                        o workspace. O cliente aparece como
                                        conectado.
                                    </li>
                                </ol>
                            </article>

                            <article :class="card">
                                <h3
                                    class="mb-2 flex items-center gap-2 text-lg font-bold"
                                >
                                    <IconShieldLock class="size-5" />
                                    Tokens e segurança
                                </h3>
                                <p
                                    class="text-sm leading-relaxed text-foreground/70"
                                >
                                    A conexão usa OAuth e enxerga apenas o
                                    workspace autorizado, com as mesmas
                                    permissões do usuário logado. Ao
                                    desconectar, os tokens de acesso e
                                    atualização são revogados na hora.
                                </p>
                            </article>
                        </div>

                        <div class="space-y-5">
                            <article
                                class="rounded-2xl border-2 border-foreground bg-foreground p-5 text-background shadow-2xs"
                            >
                                <p
                                    class="mb-3 text-sm font-bold text-background/70"
                                >
                                    Exemplo de configuração
                                </p>
                                <pre
                                    class="overflow-x-auto font-mono text-sm leading-relaxed"
                                ><code>{
  "mcpServers": {
    "ai.ther": {
      "url": "mcpUrl"
    }
  }
}</code></pre>
                            </article>

                            <article
                                class="space-y-3 rounded-2xl border-2 border-foreground bg-cyan-50 p-5 shadow-2xs"
                            >
                                <h3
                                    class="flex items-center gap-2 text-lg font-black"
                                >
                                    <IconWorld class="size-5" />
                                    O que dá para fazer
                                </h3>
                                <ul class="space-y-2 text-sm font-medium">
                                    <li class="flex items-start gap-2">
                                        <IconCheck
                                            class="mt-0.5 size-4 shrink-0"
                                        />
                                        Consultar e publicar conteúdo no
                                        workspace.
                                    </li>
                                    <li class="flex items-start gap-2">
                                        <IconCheck
                                            class="mt-0.5 size-4 shrink-0"
                                        />
                                        Criar e agendar posts em várias redes de
                                        uma vez.
                                    </li>
                                    <li class="flex items-start gap-2">
                                        <IconCheck
                                            class="mt-0.5 size-4 shrink-0"
                                        />
                                        Revisar o conteúdo adaptado para cada
                                        rede antes de publicar.
                                    </li>
                                </ul>
                            </article>
                        </div>
                    </div>
                </section>

                <!-- Planos e cobrança -->
                <section id="planos" class="scroll-mt-8 space-y-5">
                    <div class="flex items-center gap-3">
                        <div
                            class="flex size-11 items-center justify-center rounded-xl border-2 border-foreground bg-orange-200 shadow-2xs"
                        >
                            <IconCreditCard class="size-5" />
                        </div>
                        <div>
                            <p
                                class="text-xs font-black tracking-widest text-foreground/50 uppercase"
                            >
                                07
                            </p>
                            <h2 class="text-3xl font-black tracking-tight">
                                Planos e cobrança
                            </h2>
                        </div>
                    </div>

                    <div class="grid gap-5 md:grid-cols-2">
                        <article :class="card">
                            <h3 class="mb-2 text-lg font-bold">Teste</h3>
                            <p
                                class="text-sm leading-relaxed text-foreground/70"
                            >
                                Quando o cartão é exigido, o acesso começa após
                                o Checkout e dura o período de teste anunciado.
                                Quem já assinou antes não recebe um novo teste.
                            </p>
                        </article>

                        <article :class="card">
                            <h3
                                class="mb-2 flex items-center gap-2 text-lg font-bold"
                            >
                                <IconCoins class="size-5" />
                                Créditos de publicação
                            </h3>
                            <p
                                class="text-sm leading-relaxed text-foreground/70"
                            >
                                Algumas redes (como o X) consomem créditos de
                                publicação por envio. O painel de
                                <strong>Uso</strong> mostra o saldo do ciclo.
                                Quando acabam, remova a rede que consome
                                créditos ou faça upgrade.
                            </p>
                        </article>

                        <article :class="card">
                            <h3
                                class="mb-2 flex items-center gap-2 text-lg font-bold"
                            >
                                <IconWallet class="size-5" />
                                Upgrade e downgrade
                            </h3>
                            <p
                                class="text-sm leading-relaxed text-foreground/70"
                            >
                                Altere o plano em <strong>Cobrança</strong>. O
                                upgrade passa a valer logo, com cobrança
                                proporcional; o downgrade vale a partir do fim
                                do ciclo atual.
                            </p>
                        </article>

                        <article :class="card">
                            <h3 class="mb-2 text-lg font-bold">
                                Cupons e promoções
                            </h3>
                            <p
                                class="text-sm leading-relaxed text-foreground/70"
                            >
                                Dependendo da oferta ativa, um código
                                promocional pode ser aceito no Checkout.
                                Descontos e teste não são aplicados ao mesmo
                                tempo.
                            </p>
                        </article>
                    </div>
                </section>

                <!-- Solução de problemas -->
                <section id="problemas" class="scroll-mt-8 space-y-5">
                    <div class="flex items-center gap-3">
                        <div
                            class="flex size-11 items-center justify-center rounded-xl border-2 border-foreground bg-rose-200 shadow-2xs"
                        >
                            <IconAlertTriangle class="size-5" />
                        </div>
                        <div>
                            <p
                                class="text-xs font-black tracking-widest text-foreground/50 uppercase"
                            >
                                08
                            </p>
                            <h2 class="text-3xl font-black tracking-tight">
                                Solução de problemas
                            </h2>
                        </div>
                    </div>

                    <div class="grid gap-5 md:grid-cols-2">
                        <article :class="card">
                            <h3
                                class="mb-2 flex items-center gap-2 text-lg font-bold"
                            >
                                <IconUsers class="size-5" />
                                Conta social desconectada
                            </h3>
                            <p
                                class="text-sm leading-relaxed text-foreground/70"
                            >
                                O token expirou ou foi revogado. Abra
                                <strong>Configurações → Canais</strong> e
                                reconecte. Posts que estavam em risco podem ser
                                publicados normalmente depois disso.
                            </p>
                        </article>

                        <article :class="card">
                            <h3 class="mb-2 text-lg font-bold">
                                Post em risco ou com falha
                            </h3>
                            <p
                                class="text-sm leading-relaxed text-foreground/70"
                            >
                                Confira a versão de cada rede, os limites de
                                caracteres, a mídia anexada e a conexão da
                                conta. Abra o post para ver a mensagem de erro e
                                reenvie ou reagende.
                            </p>
                        </article>

                        <article :class="card">
                            <h3
                                class="mb-2 flex items-center gap-2 text-lg font-bold"
                            >
                                <IconRefresh class="size-5" />
                                Rate limits
                            </h3>
                            <p
                                class="text-sm leading-relaxed text-foreground/70"
                            >
                                As redes limitam a frequência de chamadas. O
                                ai.ther respeita esses limites e tenta novamente
                                quando possível. Evite agendar muitos posts no
                                mesmo minuto e reduza a frequência das
                                automações.
                            </p>
                        </article>

                        <article :class="card">
                            <h3
                                class="mb-2 flex items-center gap-2 text-lg font-bold"
                            >
                                <IconLifebuoy class="size-5" />
                                Outras dúvidas
                            </h3>
                            <ul
                                class="space-y-2 text-sm leading-relaxed text-foreground/70"
                            >
                                <li>
                                    <strong>Não consigo salvar:</strong> o texto
                                    pode passar do limite da rede ou conter uma
                                    expressão inválida.
                                </li>
                                <li>
                                    <strong>A automação não dispara:</strong>
                                    confirme que ela está ativa, que o gatilho
                                    está conectado e que as contas sociais estão
                                    ativas.
                                </li>
                                <li>
                                    <strong>Mídia rejeitada:</strong> verifique
                                    formato e tamanho aceitos pela rede.
                                </li>
                            </ul>
                        </article>
                    </div>
                </section>
            </main>
        </div>

        <footer class="border-t-2 border-foreground bg-card">
            <div
                class="mx-auto flex max-w-6xl flex-col gap-4 px-6 py-6 sm:flex-row sm:items-center sm:justify-between"
            >
                <p class="text-sm text-foreground/60">
                    Precisa de ajuda com o MCP? Abra as configurações do
                    workspace.
                </p>
                <Link
                    :href="mcpSettings.url()"
                    class="inline-flex items-center gap-2 text-sm font-bold underline decoration-2 underline-offset-4 hover:opacity-70"
                >
                    <IconSettings class="size-4" />
                    Configurar MCP
                </Link>
            </div>
        </footer>
    </div>
</template>
