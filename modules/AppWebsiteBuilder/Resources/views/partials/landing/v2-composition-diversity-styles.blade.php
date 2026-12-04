{{-- Prompt + design_diversity: atmosphere from design_intent (no brand token overrides). --}}
<style>
    .lp-landing.lp-design-diversity-render.lp-composition-profile-editorial section:is(#about, #services, #highlights) {
        padding-block: calc(var(--lp-section-pad, 3rem) * 1.08);
    }

    .lp-landing.lp-design-diversity-render.lp-composition-profile-minimal section:is(#about, #services, #highlights, #faq, #contact) {
        padding-block: calc(var(--lp-section-pad, 3rem) * 0.92);
    }

    .lp-landing.lp-design-diversity-render.lp-composition-profile-immersive #home.lp-hero-fullscreen .lp-hero-fullscreen-inner {
        min-height: min(78vh, 44rem);
    }

</style>