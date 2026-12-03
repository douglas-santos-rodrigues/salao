<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>@yield('title') · Fio</title>
    <style>
        * { box-sizing: border-box }
        body { margin: 0; color: #24342d; background: #f6f8f5; font: 16px/1.5 system-ui, sans-serif }
        header { background: #e5f3e9; color: #2d694f; padding: 1rem max(1.25rem, calc((100% - 60rem) / 2)); font-weight: 800; letter-spacing: .06em }
        main { width: min(100% - 2.5rem, 42rem); margin: 2.5rem auto 3.5rem }
        h1, h2 { line-height: 1.15; margin: 0 0 1rem }
        section { background: white; padding: 1.4rem; border: 1px solid #e2eae4; border-radius: 1.1rem; margin: 1rem 0; box-shadow: 0 10px 30px #274c3910 }
        form { display: grid; gap: .9rem; margin: 0 }
        label { display: grid; gap: .25rem; font-weight: 600 }
        input, select, button { font: inherit; padding: .7rem .85rem; border: 1px solid #dbe6de; border-radius: .7rem; width: 100%; background: white; color: inherit }
        input:focus, select:focus { outline: 3px solid #d5ebdc; border-color: #67a37e }
        button { width: auto; justify-self: start; cursor: pointer; background: #39765c; color: white; font-weight: 700; border-color: #39765c; padding-inline: 1.15rem }
        button:hover { background: #2d694f }
        a { color: #39765c; font-weight: 650 }
        .notice, .errors { padding: .75rem 1rem; border-radius: .45rem; overflow-wrap: anywhere }
        .notice { background: #e8f5ea; color: #2d694f }
        .errors { background: #fcecec; color: #943b3b; list-style-position: inside }
        .actions { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; margin-top: .6rem }
        .entries { padding: 0; list-style: none }
        .entries li { border-bottom: 1px solid #d5dfd9; padding: .75rem 0; overflow-wrap: anywhere }
        main > h1 { color: #2b563e; font: 600 clamp(2rem, 6vw, 3rem)/1.1 Georgia, 'Times New Roman', serif; letter-spacing: -.04em }
        main > p { color: #5d6d64 }
        .auth-main { width: min(100% - 2rem, 30rem); margin: 5vh auto }
        .auth-brand { display: flex; align-items: center; gap: .7rem; margin-bottom: 2rem; color: #2d694f; letter-spacing: .12em; font-size: .8rem; font-weight: 800 }
        .auth-mark { display: grid; place-items: center; width: 2.5rem; height: 2.5rem; border-radius: .9rem; background: #39765c; color: white; letter-spacing: 0; font: 800 1.25rem Georgia, serif }
        .auth-card { padding: clamp(1.25rem, 5vw, 2rem) }
        .auth-card h1 { margin-bottom: .5rem; color: #2b563e; font: 600 2.2rem/1.1 Georgia, 'Times New Roman', serif; letter-spacing: -.04em }
        .auth-card > p { color: #64736a }
        .auth-links { display: flex; flex-wrap: wrap; gap: .6rem 1.2rem; margin-top: 1.1rem }
        body:has(.landing) { background: #f6f8f5; color: #24342d; font-family: 'Aptos', 'Segoe UI', sans-serif }
        body:has(.landing) > header { display: none }
        body:has(.landing) > main { width: 100%; max-width: none; margin: 0; padding: 0 6vw }
        .landing { max-width: 1280px; margin: auto; min-height: 100vh }
        .landing-nav { height: 92px; display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #e2eae4 }
        .landing-brand { display: flex; gap: 11px; align-items: center; color: #2d694f; text-decoration: none; font-size: 12px; letter-spacing: 1.7px; font-weight: 850 }
        .landing-mark { width: 39px; height: 39px; display: grid; place-items: center; background: #39765c; color: white; border-radius: 13px; font: 800 20px Georgia, serif; letter-spacing: 0 }
        .landing-brand-soft { color: #a87336 }
        .landing-login { text-decoration: none; color: #2d694f; border: 1px solid #cfe0d3; padding: 10px 17px; border-radius: 999px; font-weight: 700; font-size: 14px; background: white }
        .landing-login span { color: #a87336; margin-left: 6px }
        .landing-hero { display: grid; grid-template-columns: 1.05fr .95fr; align-items: center; gap: 5vw; min-height: 555px; padding: 50px 0 62px }
        .landing-copy { max-width: 620px; padding: 25px 0 }
        .landing-eyebrow { display: flex; align-items: center; gap: 9px; color: #a87336; letter-spacing: 2px; font-size: 10px; font-weight: 850 }
        .landing-eyebrow span { width: 22px; height: 1px; background: #d09b58 }
        .landing-copy h1 { font: 500 clamp(42px, 5.2vw, 69px)/1.06 Georgia, 'Times New Roman', serif; letter-spacing: -2.6px; margin: 24px 0 20px; color: #274c39 }
        .landing-copy h1 span { color: #39765c }
        .landing-description { max-width: 460px; color: #5d6d64; font-size: 17px; line-height: 1.8 }
        .landing-actions { display: flex; align-items: center; flex-wrap: wrap; gap: 20px; margin-top: 32px }
        .landing-primary { display: inline-flex; align-items: center; gap: 19px; text-decoration: none; background: #39765c; color: white; border-radius: 12px; padding: 15px 20px; font-size: 14px; font-weight: 750; box-shadow: 0 8px 22px #39765c24 }
        .landing-primary span { color: #f6c987; font-size: 18px }
        .landing-secondary { color: #39765c; text-decoration: none; font-size: 14px; font-weight: 700 }
        .landing-note { color: #76847a; font-size: 12px; margin-top: 19px }
        .landing-art { min-height: 400px; position: relative; display: grid; place-items: center; background: #e4f2e8; border-radius: 46% 46% 22px 22px; overflow: hidden }
        .landing-art::before { content: ''; position: absolute; inset: 19px; border: 1px solid #c8dece; border-radius: 46% 46% 16px 16px }
        .art-orbit { position: absolute; width: 310px; height: 310px; border: 1px solid #c8dece; border-radius: 50%; top: 35px; right: -65px }
        .art-orbit::before, .art-orbit::after { content: ''; position: absolute; border: 1px solid #c8dece; border-radius: 50%; inset: 28px }
        .art-orbit::after { inset: 60px }
        .art-spark { position: absolute; color: #d09b58; font-size: 37px }
        .art-spark-one { top: 13%; left: 18% }
        .art-spark-two { bottom: 17%; right: 13%; font-size: 22px }
        .booking-card { position: relative; z-index: 1; width: min(82%, 365px); background: #fffefa; padding: 25px 25px 19px; border-radius: 13px; box-shadow: 0 24px 65px #24372c24; transform: rotate(-2deg) }
        .booking-head { display: flex; justify-content: space-between; color: #74847a; font-size: 9px; letter-spacing: 1.8px; font-weight: 850 }
        .booking-dot { width: 8px; height: 8px; background: #d09b58; border-radius: 50% }
        .booking-date { color: #274c39; font: 22px Georgia, serif; margin: 13px 0 15px }
        .booking-row { display: grid; grid-template-columns: 52px 1fr 20px; align-items: center; gap: 10px; padding: 13px 0; border-top: 1px solid #efeee8 }
        .booking-time { color: #58665b; font-size: 12px; font-weight: 700 }
        .booking-line { display: grid; gap: 5px }
        .booking-line i { height: 6px; width: 90%; background: #e8ebe4; border-radius: 9px }
        .booking-line i + i { width: 56%; background: #f1ede3 }
        .booking-check { width: 19px; height: 19px; border-radius: 50%; background: #e5f3e9; color: #39765c; display: grid; place-items: center; font-size: 11px }
        .booking-row-last { border-bottom: 1px solid #efeee8 }
        .booking-foot { margin-top: 16px; color: #627166; font-size: 10px }
        .booking-foot span { color: #b28d53; font-size: 9px; margin-right: 5px }
        .art-caption { position: absolute; bottom: 28px; left: 0; right: 0; text-align: center; color: #888778; font-size: 9px; font-weight: 800; letter-spacing: 2px }
        .landing-features { display: grid; grid-template-columns: repeat(3, 1fr); gap: 32px; border-top: 1px solid #e5e1d7; padding: 29px 0 31px }
        .landing-features article { display: flex; gap: 15px; align-items: flex-start }
        .feature-number { color: #a27c42; font: 15px Georgia, serif; padding-top: 3px }
        .landing-features h2 { margin: 0 0 5px; color: #2d694f; font: 20px Georgia, serif }
        .landing-features p { margin: 0; color: #778077; font-size: 12px; line-height: 1.65 }
        .landing-footer { border-top: 1px solid #e5e1d7; min-height: 58px; display: flex; align-items: center; justify-content: space-between; color: #888778; font-size: 9px; letter-spacing: 1.5px }
        .landing-footer a { color: #69746a; text-decoration: none; font-size: 11px; letter-spacing: 0 }
        @media (max-width: 760px) { body:has(.landing) > main { padding: 0 21px } .landing-nav { height: 74px } .landing-hero { grid-template-columns: 1fr; gap: 25px; padding: 42px 0 38px; min-height: 0 } .landing-copy { padding: 0 } .landing-copy h1 { font-size: clamp(43px, 12vw, 61px); letter-spacing: -1.8px } .landing-description { font-size: 15px } .landing-art { min-height: 340px } .landing-features { grid-template-columns: 1fr; gap: 18px; padding: 23px 0 } }
        @media (prefers-reduced-motion: no-preference) { .landing-primary { transition: transform .18s ease, box-shadow .18s ease } .landing-primary:hover { transform: translateY(-2px); box-shadow: 0 12px 27px #19392d30 } .landing-login { transition: border-color .18s ease, background .18s ease } .landing-login:hover { border-color: #19392d; background: #efeee5 } }
        body:has(.landing) { --ink: #202d28; --muted: #68766e; --line: #e3e9e4; --green: #377657; --green-dark: #285f46; --mint: #eaf4ec; background: #fbfcfa; color: var(--ink); font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; -webkit-font-smoothing: antialiased }
        body:has(.landing) > main { padding: 0 5.5vw }
        .landing { max-width: 1320px; color: var(--ink) }
        .scroll-progress { position: fixed; z-index: 20; top: 0; left: 0; right: 0; height: 3px; pointer-events: none }
        .scroll-progress span { display: block; width: 100%; height: 100%; background: #68a17a; transform: scaleX(0); transform-origin: left center }
        .landing-nav { position: sticky; z-index: 15; top: 0; height: 76px; margin: 0 calc(-1 * 5.5vw); padding: 0 5.5vw; background: #fbfcfaeF; border-color: transparent; backdrop-filter: saturate(170%) blur(18px); transition: box-shadow .25s ease, border-color .25s ease }
        .landing-nav.is-scrolled { border-color: var(--line); box-shadow: 0 5px 22px #18271e08 }
        .landing-brand { color: #2e6248; font-size: 15px; letter-spacing: -.03em; font-weight: 750 }
        .landing-mark { width: 34px; height: 34px; border-radius: 11px; background: var(--green); color: white; font-size: 17px }
        .landing-brand-soft { color: #73847a }
        .landing-nav-links, .landing-nav-actions { display: flex; align-items: center; gap: 25px }
        .landing-nav-links a, .landing-login { color: #53645a; text-decoration: none; font-size: 12px; font-weight: 600; border: 0; background: transparent; padding: 9px 0 }
        .landing-nav-links a:hover, .landing-login:hover { color: var(--green) }
        .landing-nav-cta { display: inline-flex; align-items: center; gap: 9px; padding: 9px 14px; border-radius: 999px; color: white; background: var(--green); text-decoration: none; font-size: 12px; font-weight: 700 }
        .landing-nav-cta:hover, .showcase-button:hover { background: var(--green-dark); color: white }
        .showcase-hero { min-height: 715px; padding: 80px 0 60px; display: grid; grid-template-columns: .88fr 1.12fr; align-items: center; gap: 4vw; position: relative }
        .showcase-heading { padding: 0 0 55px; max-width: 590px }
        .showcase-kicker, .feature-label { color: #728279; font-size: 10px; font-weight: 750; letter-spacing: .15em }
        .showcase-kicker { display: flex; align-items: center; gap: 9px }
        .kicker-dot { width: 7px; height: 7px; border-radius: 50%; background: #7eae86 }
        .showcase-heading h1 { margin: 25px 0 22px; color: #263d31; font-size: clamp(44px, 5.5vw, 75px); font-weight: 650; letter-spacing: -.075em; line-height: 1.02 }
        .showcase-heading h1 span { color: #659274 }
        .showcase-lede { max-width: 420px; color: var(--muted); font-size: 17px; line-height: 1.75 }
        .showcase-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 22px; margin-top: 30px }
        .showcase-button { display: inline-flex; align-items: center; gap: 17px; padding: 14px 19px; border-radius: 999px; color: white; background: var(--green); text-decoration: none; font-size: 13px; font-weight: 700; transition: background .2s ease, transform .2s ease }
        .showcase-button:hover { transform: translateY(-1px) }
        .showcase-button span { color: #dcebdc; font-size: 17px }
        .showcase-text-link { color: #45664f; text-decoration: none; font-size: 12px; font-weight: 650 }
        .product-stage { min-height: 490px; position: relative; display: grid; place-items: center; isolation: isolate }
        .stage-glow { position: absolute; z-index: -1; width: 82%; aspect-ratio: 1; border-radius: 50%; background: radial-gradient(circle, #e6f1e7 0%, #eff5ef 48%, #fbfcfa00 72%) }
        .product-window { width: min(100%, 620px); background: #fff; border: 1px solid #e6ebe7; border-radius: 17px; box-shadow: 0 35px 100px #263d3118, 0 5px 18px #263d3108; transform: perspective(1400px) rotateY(-4deg) rotateX(2deg); overflow: hidden }
        .window-top { height: 59px; display: flex; align-items: center; justify-content: space-between; padding: 0 21px; border-bottom: 1px solid #edf0ed }
        .window-brand { display: flex; align-items: center; gap: 8px; color: #3d5145; font-size: 11px; font-weight: 700 }
        .mini-mark { display: grid; place-items: center; width: 25px; height: 25px; border-radius: 8px; background: var(--green); color: white; font-size: 11px }
        .window-avatar { display: grid; place-items: center; width: 28px; height: 28px; border-radius: 50%; color: #477354; background: #e9f3e9; font-size: 11px; font-weight: 700 }
        .window-content { padding: 27px 30px 18px }
        .window-overline { color: #8b9890; font-size: 9px; letter-spacing: .13em; font-weight: 700 }
        .window-title-row { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin: 13px 0 24px }
        .window-title-row h2 { margin: 0 0 4px; color: #293d31; font-size: 23px; letter-spacing: -.04em }
        .window-title-row p { margin: 0; color: #87938b; font-size: 11px }
        .date-pill { padding: 8px 11px; border: 1px solid #e6ece7; border-radius: 9px; color: #54675a; font-size: 10px; font-weight: 650 }
        .schedule-summary { display: flex; align-items: center; justify-content: space-between; margin-bottom: 4px; color: #4b6152; font-size: 10px }
        .schedule-summary i, .window-bottom i { display: inline-block; width: 7px; height: 7px; margin-right: 6px; background: #68a17a; border-radius: 50% }
        .schedule-summary b { color: #8b9890; font-size: 9px; font-weight: 550 }
        .schedule-entry { display: grid; grid-template-columns: 52px 3px minmax(0, 1fr) 20px; gap: 12px; align-items: center; min-height: 69px; border-top: 1px solid #eef1ed }
        .schedule-time { color: #53675a; font-size: 11px; font-variant-numeric: tabular-nums; font-weight: 700 }
        .schedule-indicator { width: 3px; height: 38px; border-radius: 3px; background: #6eaa7e }
        .indicator-warm { background: #e6aa70 }
        .indicator-blue { background: #88aeba }
        .schedule-detail { min-width: 0; display: grid; gap: 4px }
        .schedule-detail b { overflow: hidden; color: #374b3d; font-size: 11px; text-overflow: ellipsis; white-space: nowrap }
        .schedule-detail small { color: #8a968d; font-size: 9px }
        .schedule-status { color: #65a077; font-size: 14px; text-align: center }
        .window-bottom { display: flex; justify-content: space-between; padding: 13px 20px; border-top: 1px solid #edf0ed; background: #fdfefd; color: #87938b; font-size: 9px }
        .window-bottom i { width: 6px; height: 6px }
        .stage-caption { position: absolute; bottom: 8px; right: 4%; display: flex; gap: 14px; color: #88958c; font-size: 9px }
        .stage-caption span:first-child { color: #527b5c; letter-spacing: .13em; font-weight: 750 }
        .scroll-cue { position: absolute; bottom: 25px; left: 0; display: flex; align-items: center; gap: 9px; color: #87938b; text-decoration: none; font-size: 10px }
        .scroll-cue span { display: inline-block; height: 24px; width: 15px; border: 1px solid #abb8ae; border-radius: 9px; position: relative }
        .scroll-cue span::after { content: ''; position: absolute; top: 4px; left: 6px; width: 2px; height: 5px; background: #6d9c75; border-radius: 2px }
        .statement-section { min-height: 440px; display: grid; align-content: center; justify-items: center; text-align: center; padding: 75px 20px; background: #f1f6f1; border-radius: 24px }
        .statement-section .showcase-kicker { justify-content: center }
        .statement-section h2, .closing-panel h2 { margin: 18px 0 15px; color: #2e4536; font-size: clamp(34px, 4.6vw, 58px); letter-spacing: -.065em; line-height: 1.08 }
        .statement-section h2 span { color: #699476 }
        .statement-copy { max-width: 550px; margin: 0; color: #68766e; font-size: 15px; line-height: 1.8 }
        .feature-showcase { padding: 85px 0 105px; display: grid; gap: 24px }
        .feature-card { min-height: 355px; display: grid; grid-template-columns: .82fr 1.18fr; align-items: center; gap: 30px; padding: 45px 6%; overflow: hidden; border-radius: 22px }
        .feature-agenda { background: #f1f6f1 }
        .feature-team { grid-template-columns: .95fr 1.05fr; background: #f7f3ec }
        .feature-mobile { background: #edf4f5 }
        .feature-copy { max-width: 370px }
        .feature-label { color: #75907b }
        .feature-copy h2 { margin: 18px 0 13px; color: #2e4536; font-size: clamp(29px, 3.5vw, 42px); line-height: 1.08; letter-spacing: -.06em }
        .feature-copy p { margin: 0; color: #6c7a70; font-size: 13px; line-height: 1.8 }
        .feature-copy > a { display: inline-flex; gap: 10px; margin-top: 19px; color: #39765c; text-decoration: none; font-size: 11px; font-weight: 700 }
        .feature-visual { min-height: 270px; display: grid; place-items: center; position: relative }
        .mini-calendar { width: min(100%, 450px); padding: 22px; background: #fff; border: 1px solid #e9eee9; border-radius: 13px; box-shadow: 0 20px 55px #283b2f12; transform: rotate(1deg) }
        .mini-calendar-head { display: flex; justify-content: space-between; color: #53675a; font-size: 11px; font-weight: 700 }
        .mini-calendar-head span + span { color: #94a097; font-size: 9px; font-weight: 500 }
        .mini-day { display: grid; gap: 2px; margin: 17px 0 10px; color: #829187; font-size: 8px }
        .mini-day b { color: #344b3a; font-size: 21px }
        .mini-slot { display: grid; grid-template-columns: 40px 3px minmax(45px, 1fr) auto; gap: 10px; align-items: center; min-height: 43px; border-top: 1px solid #eff2ee; color: #829087; font-size: 9px }
        .mini-slot i { height: 23px; border-radius: 3px; background: #75aa80 }
        .mini-slot i.slot-peach { background: #e7ad75 }
        .mini-slot i.slot-blue { background: #8eb5c1 }
        .mini-slot b { color: #46594a; font-size: 10px }
        .mini-slot small { color: #8a978e; font-size: 8px }
        .team-panel { width: min(100%, 410px); padding: 23px; background: white; border: 1px solid #eeeae3; border-radius: 14px; box-shadow: 0 20px 55px #4c402b10; transform: rotate(-1deg) }
        .team-panel-heading { display: flex; align-items: center; justify-content: space-between; margin-bottom: 17px }
        .team-panel-heading div { display: grid; gap: 3px }
        .team-panel-heading small { color: #9b907d; font-size: 8px; letter-spacing: .12em }
        .team-panel-heading b { color: #39483b; font: 22px Georgia, serif }
        .team-add { display: grid; place-items: center; width: 30px; height: 30px; border-radius: 9px; background: #eaf4ec; color: #39765c; font-size: 20px }
        .team-person { display: flex; gap: 10px; align-items: center; padding: 12px 0; border-top: 1px solid #f0eee9 }
        .person-avatar { display: grid; place-items: center; width: 34px; height: 34px; border-radius: 50%; color: #497653; font-size: 11px; font-weight: 700 }
        .avatar-green { background: #e5f1e6 }
        .avatar-peach { background: #f8e9dc; color: #9c6a41 }
        .team-person > span:nth-child(2) { display: grid; gap: 3px; flex: 1 }
        .team-person b { color: #435447; font-size: 10px }
        .team-person small { color: #909a92; font-size: 9px }
        .team-person > i { padding: 4px 7px; border-radius: 99px; background: #eef6ee; color: #5c8a62; font-size: 8px; font-style: normal }
        .team-invite { padding: 11px; border: 1px dashed #d4e2d5; border-radius: 8px; color: #548160; text-align: center; font-size: 9px; margin-top: 9px }
        .phone-frame { width: 205px; min-height: 305px; padding: 10px; border: 5px solid #35453b; border-radius: 31px; background: #35453b; box-shadow: 0 25px 55px #24392c24; transform: rotate(3deg) }
        .phone-speaker { position: absolute; z-index: 2; top: 17px; left: calc(50% - 19px); width: 38px; height: 5px; border-radius: 5px; background: #35453b }
        .phone-content { height: 100%; min-height: 280px; padding: 25px 12px 9px; border-radius: 21px; background: #fbfcfa }
        .phone-greeting { display: flex; justify-content: space-between; color: #324838; font: 16px Georgia, serif }
        .phone-greeting span { color: #ca9a5c; font-size: 12px }
        .phone-content > small { display: block; margin-top: 12px; color: #919c93; font-size: 7px; letter-spacing: .09em }
        .phone-content h3 { margin: 7px 0 10px; color: #354b3b; font-size: 21px }
        .phone-appointment { display: flex; gap: 9px; align-items: flex-start; padding: 9px 0; border-top: 1px solid #e9eee9; color: #689074; font-size: 8px }
        .phone-appointment div { display: grid; gap: 3px }
        .phone-appointment b { color: #485a4c; font-size: 8px }
        .phone-appointment small { color: #89958c; font-size: 7px }
        .phone-tab { display: flex; justify-content: space-around; margin-top: 9px; padding-top: 8px; border-top: 1px solid #e9eee9; color: #63906d; font-size: 11px }
        .phone-tab span { display: grid; justify-items: center; gap: 2px }
        .phone-tab small { font-size: 7px }
        .closing-panel { padding: 78px 20px; margin-bottom: 45px; display: grid; justify-items: center; text-align: center; border-radius: 24px; background: #eaf4ec }
        .closing-panel h2 { margin-bottom: 24px; font-size: clamp(31px, 4.4vw, 54px) }
        .closing-panel h2 span { color: #679274 }
        .closing-panel > p:last-child { margin: 14px 0 0; color: #7a897f; font-size: 10px }
        .audience-strip { padding: 48px 2px; border-bottom: 1px solid var(--line); display: flex; align-items: center; justify-content: space-between; gap: 25px }
        .audience-strip > span { flex-shrink: 0; color: #859188; font-size: 9px; letter-spacing: .15em; font-weight: 750 }
        .audience-strip > div { display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: 13px }
        .audience-strip b { color: #506256; font-size: 12px; font-weight: 600 }
        .audience-strip i { width: 4px; height: 4px; border-radius: 50%; background: #bdc9bf }
        .daily-rhythm { padding: 120px 4%; display: grid; grid-template-columns: .8fr 1.2fr; gap: 8vw; align-items: center }
        .daily-rhythm-heading { max-width: 420px }
        .daily-rhythm-heading h2, .team-highlight h2 { margin: 18px 0 14px; color: #2e4536; font-size: clamp(37px, 4.5vw, 56px); line-height: 1.05; letter-spacing: -.07em }
        .daily-rhythm-heading h2 span { color: #70987a }
        .daily-rhythm-heading > p:last-child, .team-highlight-copy > p:not(.showcase-kicker) { color: #6c7a70; font-size: 13px; line-height: 1.8 }
        .rhythm-steps { border-top: 1px solid var(--line) }
        .rhythm-steps article { display: grid; grid-template-columns: 34px 1fr 25px; gap: 14px; align-items: start; padding: 21px 0; border-bottom: 1px solid var(--line) }
        .rhythm-steps article > span { color: #79a182; font-size: 10px; font-weight: 750; padding-top: 3px }
        .rhythm-steps h3 { margin: 0 0 5px; color: #384d3d; font-size: 15px; letter-spacing: -.02em }
        .rhythm-steps p { max-width: 430px; margin: 0; color: #7a877e; font-size: 11px; line-height: 1.75 }
        .rhythm-steps article > b { color: #82a78a; font-size: 15px; font-weight: 500 }
        .team-highlight { min-height: 400px; margin-bottom: 95px; padding: 55px 8%; display: grid; grid-template-columns: .8fr 1.2fr; gap: 6vw; align-items: center; background: #f1f6f1; border-radius: 24px; overflow: hidden }
        .team-highlight-copy { max-width: 350px }
        .team-highlight h2 { font-size: clamp(38px, 4.3vw, 52px) }
        .team-highlight-copy > a { display: inline-flex; gap: 10px; margin-top: 13px; color: #39765c; text-decoration: none; font-size: 11px; font-weight: 700 }
        .team-highlight-art { height: 280px; position: relative; display: grid; place-items: center; overflow: hidden }
        .orbit { position: absolute; border: 1px solid #d6e4d8; border-radius: 50%; width: 240px; height: 240px }
        .orbit-a { width: 190px; height: 190px }
        .orbit-b { width: 310px; height: 310px }
        .orbit-c { width: 425px; height: 425px }
        .orbit-center { z-index: 1; display: grid; place-items: center; width: 63px; height: 63px; border-radius: 21px; background: #39765c; box-shadow: 0 9px 22px #39765c35; color: white; font: 700 24px Georgia, serif }
        .orbit-person { z-index: 2; position: absolute; display: grid; place-items: center; width: 40px; height: 40px; border: 4px solid #f1f6f1; border-radius: 50%; background: #f8e8d9; color: #98683f; font-size: 11px; font-weight: 750 }
        .person-one { top: 17%; left: 31%; background: #e0efe2; color: #4f7d59 }
        .person-two { right: 19%; top: 39%; background: #f4e5de; color: #9b6950 }
        .person-three { left: 28%; bottom: 16%; background: #e2edf1; color: #587788 }
        .orbit-caption { position: absolute; bottom: 2px; color: #829087; font-size: 8px; letter-spacing: .16em; font-weight: 700 }
        .showcase-footer { min-height: 78px; display: flex; align-items: center; justify-content: space-between; gap: 18px; border-top: 1px solid var(--line); color: #849087; font-size: 10px }
        .showcase-footer .landing-brand { font-size: 13px }
        .showcase-footer > a:not(.landing-brand) { color: #62736a; text-decoration: none; font-size: 10px }
        .showcase-footer small { color: #99a39c; font-size: 9px }
        .reveal { opacity: 0; transform: translateY(22px); transition: opacity .7s ease, transform .7s cubic-bezier(.2,.7,.2,1) }
        .reveal.is-visible { opacity: 1; transform: translateY(0) }
        @media (max-width: 850px) { body:has(.landing) > main { padding: 0 22px } .landing-nav { margin: 0 -22px; padding: 0 22px } .showcase-hero { grid-template-columns: 1fr; gap: 5px; padding: 68px 0 76px; min-height: 0 } .showcase-heading { padding: 0; max-width: 680px } .product-stage { min-height: 390px } .product-window { width: min(100%, 600px); transform: none } .scroll-cue { bottom: 22px } .feature-card, .feature-team { grid-template-columns: 1fr; gap: 18px; padding: 34px 7% } .feature-team .feature-copy { order: 0 } .feature-team .feature-visual { order: 1 } .feature-showcase { padding: 50px 0 65px } .statement-section { min-height: 360px } .daily-rhythm { grid-template-columns: 1fr; gap: 30px; padding: 80px 3% } .team-highlight { grid-template-columns: 1fr; gap: 10px; padding: 40px 7% } .team-highlight-art { min-height: 260px } }
        @media (max-width: 560px) { .landing-nav { height: 66px; gap: 12px } .landing-nav-links { display: none } .landing-nav-actions { gap: 16px } .landing-nav-cta { padding: 8px 11px } .showcase-hero { padding-top: 54px } .showcase-heading h1 { font-size: clamp(42px, 12vw, 58px); letter-spacing: -.07em } .showcase-lede { font-size: 14px } .showcase-actions { align-items: flex-start; flex-direction: column; gap: 15px } .product-stage { min-height: 310px } .window-content { padding: 21px 17px 12px } .schedule-entry { grid-template-columns: 43px 3px minmax(0, 1fr) 16px; gap: 8px; min-height: 61px } .window-top { height: 49px; padding: 0 15px } .stage-caption { right: 0; bottom: 2px } .statement-section { padding: 55px 18px; border-radius: 18px } .statement-section h2 { font-size: 35px } .statement-copy { font-size: 13px } .feature-card { padding: 28px 18px } .feature-visual { min-height: 230px } .mini-calendar, .team-panel { padding: 17px } .closing-panel { padding: 56px 16px; border-radius: 18px } .audience-strip { align-items: flex-start; flex-direction: column; padding: 31px 0 } .audience-strip > div { justify-content: flex-start; gap: 10px } .audience-strip b { font-size: 10px } .daily-rhythm { padding: 65px 0 } .rhythm-steps article { grid-template-columns: 25px 1fr 16px; gap: 10px } .team-highlight { border-radius: 18px; margin-bottom: 60px; padding: 31px 20px } .team-highlight-art { min-height: 235px; margin: 0 -10px } .orbit-c { width: 355px; height: 355px } .showcase-footer { align-items: flex-start; flex-wrap: wrap; padding: 18px 0; justify-content: space-between } .showcase-footer > span { width: calc(100% - 150px); text-align: right } }
        @media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto } .reveal { opacity: 1; transform: none; transition: none } }
        html:has(.landing) { scroll-behavior: smooth; scroll-padding-top: 88px }
        body:has(.concept-page) { --navy: #10264a; --navy-2: #18365b; --lime: #d8f51a; --concept-green: #34765a; background: #f8fafc; color: #162d4f; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif }
        body:has(.concept-page) > main { width: 100%; max-width: none; padding: 0 5vw; margin: 0 auto }
        .concept-page { max-width: 1380px; color: #162d4f }
        .landing-nav { position: sticky; z-index: 15; top: 0; height: 70px; margin: 0 -5vw; padding: 0 5vw; background: #ffffffed; backdrop-filter: blur(18px) saturate(160%); border-color: transparent; transition: box-shadow .22s ease, border-color .22s ease }
        .landing-nav.is-scrolled { border-color: #e5eaf1; box-shadow: 0 4px 18px #10264a0c }
        .landing-brand { color: #16345a; gap: 9px; font-size: 14px; font-weight: 800; letter-spacing: -.03em }
        .landing-brand > span:last-child { display: grid; gap: 1px }
        .landing-brand small { color: #8493a6; font-size: 7px; letter-spacing: .16em; font-weight: 700 }
        .landing-mark { width: 33px; height: 33px; border-radius: 10px; background: #193b66; color: var(--lime); font: 800 17px Georgia, serif }
        .landing-nav-links { display: flex; align-items: center; gap: 30px }
        .landing-nav-links a, .landing-login { color: #425771; font-size: 11px; font-weight: 650; text-decoration: none }
        .landing-nav-links a:hover, .landing-login:hover { color: #1b5a83 }
        .landing-nav-actions { gap: 22px }
        .landing-nav-cta { display: inline-flex; align-items: center; gap: 8px; padding: 10px 16px; background: var(--lime); color: #122944; border-radius: 99px; box-shadow: 0 5px 15px #b4d52735; font-size: 11px; font-weight: 800; text-decoration: none }
        .concept-hero { position: relative; min-height: 620px; display: grid; grid-template-columns: .92fr 1.08fr; gap: 3vw; align-items: center; padding: 70px 6.5% 72px; overflow: hidden; border-radius: 0 0 23px 23px; background: radial-gradient(ellipse at 80% 40%, #1b405a 0%, transparent 43%), linear-gradient(118deg, #10264a 0%, #10264a 51%, #18344b 100%); color: white }
        .concept-hero::before { content: ''; position: absolute; inset: 0; pointer-events: none; opacity: .19; background-image: radial-gradient(#d9f51a 0.55px, transparent .55px); background-size: 23px 23px; mask-image: linear-gradient(90deg, transparent 25%, #000 100%) }
        .concept-copy { position: relative; z-index: 1; max-width: 550px }
        .concept-kicker { display: flex; align-items: center; gap: 9px; color: #779083; font-size: 9px; font-weight: 800; letter-spacing: .17em }
        .concept-hero .concept-kicker { display: inline-flex; padding: 9px 13px; border: 1px solid #d8f51a46; border-radius: 99px; color: var(--lime); background: #d8f51a0e; box-shadow: 0 0 25px #d8f51a12 }
        .concept-kicker > span { width: 6px; height: 6px; border-radius: 50%; background: var(--lime) }
        .concept-copy h2 { margin: 24px 0 20px; color: #f8fbff; font-size: clamp(42px, 5.2vw, 70px); line-height: 1.02; letter-spacing: -.075em; font-weight: 720 }
        .concept-copy h2 span { color: var(--lime) }
        .concept-lede { max-width: 430px; color: #c0cede; font-size: 15px; line-height: 1.8 }
        .concept-actions { display: flex; align-items: center; flex-wrap: wrap; gap: 22px; margin-top: 28px }
        .concept-button { display: inline-flex; align-items: center; justify-content: center; gap: 14px; padding: 14px 19px; border-radius: 12px; background: var(--lime); color: #132b48; font-size: 12px; font-weight: 800; text-decoration: none; box-shadow: 0 6px 21px #d8f51a30; transition: transform .2s ease, box-shadow .2s ease }
        .concept-button:hover { color: #132b48; transform: translateY(-2px); box-shadow: 0 10px 28px #d8f51a45 }
        .concept-button span { font-size: 17px }
        .concept-secondary { color: #edf3f8; text-decoration: none; font-size: 11px; font-weight: 700 }
        .concept-promises { display: flex; flex-wrap: wrap; gap: 17px; margin-top: 24px; color: #adbdca; font-size: 9px }
        .concept-promises i { margin-right: 4px; color: var(--lime); font-size: 11px; font-style: normal }
        .concept-visual { min-height: 465px; position: relative; display: grid; place-items: center }
        .concept-orb { position: absolute; width: 410px; height: 410px; border-radius: 50%; background: radial-gradient(circle, #254960 0%, #1a3852 43%, #1c394700 70%); box-shadow: 0 0 100px #b9e01b0a }
        .concept-phone { position: relative; z-index: 2; width: 270px; padding: 9px; border: 1px solid #ffffff75; border-radius: 38px; background: linear-gradient(140deg, #dbe0da, #505d68 13%, #182a3b 22%, #0a1827); box-shadow: 0 28px 85px #020b1b80, inset 0 0 0 2px #ffffff40; transform: perspective(1100px) rotateY(-10deg) rotateZ(4deg) }
        .concept-phone::after { content: ''; position: absolute; right: -4px; top: 95px; width: 4px; height: 47px; background: #98a3a0; border-radius: 0 4px 4px 0 }
        .concept-phone-camera { position: absolute; z-index: 3; top: 14px; left: 50%; width: 70px; height: 19px; transform: translateX(-50%); border-radius: 99px; background: #0d1722 }
        .concept-phone-screen { min-height: 413px; padding: 36px 14px 11px; border-radius: 29px; background: #fbfcfa; color: #203a31; overflow: hidden }
        .phone-topline { display: flex; align-items: center; justify-content: space-between; color: #6f7c75; font-size: 10px }
        .phone-topline b { color: #31543e; font-size: 10px }
        .phone-hello { display: flex; justify-content: space-between; margin-top: 21px; color: #274232; font: 19px Georgia, serif }
        .phone-hello span { color: #b98c4b; font-size: 13px }
        .phone-date { display: block; margin-top: 8px; color: #8b9790; font-size: 7px; letter-spacing: .09em }
        .phone-heading { display: flex; justify-content: space-between; align-items: center; margin-top: 17px; padding-bottom: 8px; border-bottom: 1px solid #e9eeea }
        .phone-heading b { color: #334a39; font-size: 17px }
        .phone-heading span { padding: 5px 7px; border: 1px solid #e6ebe6; border-radius: 6px; color: #66756b; font-size: 7px }
        .phone-count { padding: 11px 0 4px; color: #687b6d; font-size: 8px }
        .phone-count i { display: inline-block; width: 6px; height: 6px; margin-right: 4px; border-radius: 50%; background: #7ea681 }
        .concept-appointment { display: grid; grid-template-columns: 39px 3px 1fr; gap: 8px; align-items: center; min-height: 59px; border-bottom: 1px solid #ecf0ec }
        .concept-hour { color: #566b5a; font-size: 8px; font-weight: 700 }
        .concept-appointment > i { height: 32px; border-radius: 3px; background: #6fa77b }
        .concept-appointment > i.phone-peach { background: #dfa76c }
        .concept-appointment > i.phone-blue { background: #7faab4 }
        .concept-appointment > div { display: grid; gap: 3px }
        .concept-appointment b { color: #44564a; font-size: 8px }
        .concept-appointment small { color: #8a968e; font-size: 7px }
        .concept-phone-tabs { display: flex; justify-content: space-around; padding-top: 10px; color: #4c8060; font-size: 11px }
        .concept-phone-tabs span { display: grid; justify-items: center; gap: 2px }
        .concept-phone-tabs small { color: #77847b; font-size: 6px }
        .concept-float { position: absolute; z-index: 4; right: 1%; bottom: 16%; display: flex; align-items: center; gap: 9px; padding: 11px 15px 11px 10px; border: 1px solid #ffffffba; border-radius: 12px; background: #fff; box-shadow: 0 15px 44px #0513263d; transform: rotate(-2deg) }
        .concept-float-icon { display: grid; place-items: center; width: 27px; height: 27px; border-radius: 9px; background: #eaf5e9; color: #3e8253; font-size: 13px }
        .concept-float > span:last-child { display: grid; gap: 3px }
        .concept-float b { color: #3a4e40; font-size: 9px }
        .concept-float small { color: #87928a; font-size: 7px }
        .concept-visual-note { position: absolute; right: 9%; bottom: 4%; color: #9db3b7; font-size: 7px; letter-spacing: .14em }
        .concept-audience { display: flex; flex-direction: column; align-items: center; gap: 20px; padding: 39px 10px 43px; border-bottom: 1px solid #e6ebef; text-align: center }
        .concept-audience > span { color: #8593a1; font-size: 8px; font-weight: 750; letter-spacing: .16em }
        .concept-audience > div { display: flex; justify-content: center; flex-wrap: wrap; gap: 10px }
        .concept-audience b { padding: 10px 17px; border: 1px solid #e6ebef; border-radius: 99px; background: white; color: #53677b; box-shadow: 0 3px 12px #16345a08; font-size: 10px; font-weight: 600 }
        .concept-benefits { margin: 0 -5vw; padding: 96px 8vw 105px; background: linear-gradient(180deg, #f1f6fb 0%, #f7f9fc 100%) }
        .concept-section-heading { max-width: 540px; margin: 0 auto 42px; text-align: center }
        .concept-section-heading .concept-kicker { justify-content: center; color: #72907c }
        .concept-section-heading h2 { margin: 15px 0 12px; color: #142c50; font-size: clamp(34px, 4vw, 48px); font-weight: 720; letter-spacing: -.065em; line-height: 1.07 }
        .concept-section-heading > p:last-child { color: #718096; font-size: 12px; line-height: 1.75 }
        .benefit-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; max-width: 1050px; margin: 0 auto }
        .benefit-card { min-height: 175px; padding: 21px; border: 1px solid #e2eaf1; border-radius: 15px; background: #fff; box-shadow: 0 10px 30px #18365b0a; transition: transform .2s ease, box-shadow .2s ease }
        .benefit-card:hover { transform: translateY(-3px); box-shadow: 0 16px 35px #18365b12 }
        .benefit-icon { display: grid; place-items: center; width: 35px; height: 35px; border-radius: 10px; background: var(--lime); color: #173150; font-size: 17px }
        .benefit-card h3 { margin: 17px 0 7px; color: #183453; font-size: 13px; letter-spacing: -.02em }
        .benefit-card p { margin: 0; color: #748296; font-size: 10px; line-height: 1.7 }
        .concept-how { display: grid; grid-template-columns: .85fr 1.15fr; gap: 8vw; align-items: center; padding: 105px 7% }
        .concept-how-intro h2, .concept-app h2 { margin: 17px 0 12px; color: #163252; font-size: clamp(34px, 4.2vw, 50px); line-height: 1.06; letter-spacing: -.07em }
        .concept-how-intro h2 span, .concept-app h2 span { color: #679074 }
        .concept-how-intro > p:not(.concept-kicker), .concept-app-copy > p:not(.concept-kicker) { max-width: 410px; color: #728094; font-size: 12px; line-height: 1.8 }
        .concept-how-intro .concept-button { margin-top: 12px }
        .concept-steps { border-top: 1px solid #e5ebef }
        .concept-steps article { display: grid; grid-template-columns: 33px 1fr; gap: 15px; padding: 21px 0; border-bottom: 1px solid #e5ebef }
        .concept-steps article > span { color: #83a187; font-size: 10px; font-weight: 750 }
        .concept-steps h3 { margin: 0 0 5px; color: #2b4656; font-size: 13px }
        .concept-steps p { max-width: 470px; margin: 0; color: #778598; font-size: 10px; line-height: 1.75 }
        .concept-app { display: grid; grid-template-columns: .85fr 1.15fr; gap: 7vw; align-items: center; padding: 65px 9%; margin-bottom: 77px; border-radius: 20px; background: #eff5f8 }
        .concept-app-panel { overflow: hidden; border: 1px solid #e5ebed; border-radius: 13px; background: white; box-shadow: 0 22px 55px #18375315; transform: rotate(1.2deg) }
        .panel-header { display: flex; justify-content: space-between; padding: 15px 18px; border-bottom: 1px solid #ecf0ed; color: #51665a; font-size: 9px; font-weight: 700 }
        .panel-header i { display: inline-block; width: 6px; height: 6px; margin-right: 6px; border-radius: 50%; background: #71a77c }
        .panel-header b { color: #738176; font-size: 8px; font-weight: 600 }
        .panel-body { padding: 22px }
        .panel-body > small { color: #93a096; font-size: 8px; letter-spacing: .11em }
        .panel-body h3 { margin: 9px 0 18px; color: #2e4939; font-size: 17px }
        .panel-line { display: grid; grid-template-columns: 44px 3px 1fr auto; gap: 10px; align-items: center; min-height: 46px; border-top: 1px solid #eef1ee; color: #738176; font-size: 8px }
        .panel-line > i { height: 24px; border-radius: 3px; background: #6fa77b }
        .panel-line > i.phone-peach { background: #dfa76c }
        .panel-line > i.phone-blue { background: #7faab4 }
        .panel-line b { color: #4b5e4e }
        .panel-line small { color: #8b978e }
        .panel-footer { display: flex; justify-content: space-around; padding: 12px; border-top: 1px solid #edf0ed; color: #718179; font-size: 8px }
        .concept-text-link { display: inline-block; margin-top: 10px; color: #39765c; font-size: 11px; font-weight: 750; text-decoration: none }
        .concept-text-link span { margin-left: 7px }
        .concept-closing { margin: 0 -5vw; padding: 76px 20px 80px; display: grid; justify-items: center; text-align: center; background: linear-gradient(118deg, #10264a, #18344b); color: white }
        .concept-closing .concept-kicker { color: var(--lime) }
        .concept-closing h2 { margin: 15px 0 23px; color: #f8fbff; font-size: clamp(33px, 4.5vw, 53px); line-height: 1.07; letter-spacing: -.07em }
        .concept-closing > a:last-child { margin-top: 14px; color: #d0d9e2; font-size: 10px; text-decoration: none }
        .concept-footer { min-height: 76px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 15px; color: #8190a0; font-size: 9px }
        .concept-footer > a:not(.landing-brand) { color: #617487; text-decoration: none; font-size: 9px }
        @media (max-width: 850px) { .concept-hero { grid-template-columns: 1fr 1fr; padding: 55px 5%; gap: 15px } .concept-copy h2 { font-size: clamp(40px, 6vw, 58px) } .concept-phone { width: 240px } .concept-phone-screen { min-height: 395px } .concept-float { right: -2% } .benefit-grid { grid-template-columns: repeat(2, 1fr) } .concept-how, .concept-app { gap: 35px; padding: 75px 5% } }
        @media (max-width: 620px) { body:has(.concept-page) > main { padding: 0 16px } .landing-nav { height: 64px; margin: 0 -16px; padding: 0 16px; gap: 8px } .landing-nav-links { display: none } .landing-nav-actions { gap: 13px } .landing-nav-cta { padding: 9px 12px; font-size: 10px } .concept-hero { grid-template-columns: 1fr; padding: 54px 22px 35px; margin: 0 -16px; border-radius: 0 0 17px 17px } .concept-copy h2 { font-size: clamp(46px, 13vw, 62px) } .concept-lede { font-size: 13px } .concept-promises { gap: 9px 14px; font-size: 8px } .concept-visual { min-height: 430px; margin-top: 7px } .concept-phone { width: 245px; transform: perspective(900px) rotateY(-7deg) rotateZ(3deg) } .concept-float { right: -3%; bottom: 13% } .concept-audience { padding: 30px 3px } .concept-audience > div { gap: 7px } .concept-audience b { padding: 8px 11px; font-size: 9px } .concept-benefits { margin: 0 -16px; padding: 70px 18px }
            .concept-section-heading { margin-bottom: 28px } .benefit-grid { grid-template-columns: 1fr; gap: 10px } .benefit-card { min-height: 0; padding: 17px; display: grid; grid-template-columns: 36px 1fr; column-gap: 12px; align-items: center } .benefit-card h3 { margin: 0 0 4px } .benefit-card p { grid-column: 2 } .benefit-icon { grid-row: span 2 } .concept-how { grid-template-columns: 1fr; padding: 67px 3%; gap: 30px } .concept-app { grid-template-columns: 1fr; margin: 0 0 55px; padding: 33px 21px; gap: 23px } .concept-app-panel { transform: none } .concept-closing { margin: 0 -16px; padding: 63px 20px } .concept-footer { padding: 17px 0; justify-content: space-between } .concept-footer > span { max-width: 135px; text-align: right } }

        /* A página pública usa fundos de ponta a ponta, com o conteúdo alinhado ao centro. */
        body:has(.concept-page) > main { padding: 0; overflow: clip }
        .concept-page { --landing-nav-height: 76px; width: 100%; max-width: none; margin: 0; overflow: clip }
        .concept-page > section { margin: 0; border: 0; border-radius: 0; box-shadow: none; }
        .landing-nav { margin: 0; padding-inline: max(24px, calc((100vw - 1000px) / 2)); }
        .concept-hero { min-height: max(700px, calc(100svh - 70px)); padding: 78px max(8vw, calc((100vw - 1000px) / 2)); border-radius: 0; }
        .concept-copy h2 { font-size: clamp(48px, 4.1vw, 64px); }
        .concept-audience { padding: 42px 24px 46px; }
        .concept-benefits { margin: 0; padding: 100px max(8vw, calc((100vw - 1260px) / 2)) 112px; }
        .concept-how { padding-inline: max(8vw, calc((100vw - 1160px) / 2)); }
        .concept-app { margin: 0; padding: 100px max(8vw, calc((100vw - 1160px) / 2)); border-radius: 0; }
        .concept-closing { margin: 0; padding: 90px 24px 96px; }
        .concept-footer { padding: 20px max(24px, calc((100vw - 1260px) / 2)); }
        @media (max-width: 850px) {
            .concept-hero { min-height: max(680px, calc(100svh - 70px)); padding-inline: 7vw; }
            .concept-copy h2 { font-size: clamp(43px, 6vw, 58px); }
            .concept-benefits, .concept-how, .concept-app { padding-inline: 7vw; }
        }
        @media (max-width: 620px) {
            body:has(.concept-page) > main { padding: 0; }
            .landing-nav { margin: 0; padding-inline: 16px; }
            .concept-hero { min-height: 0; padding: 58px 22px 30px; border-radius: 0; }
            .concept-copy h2 { font-size: clamp(43px, 12vw, 58px); }
            .concept-audience { padding: 30px 16px; }
            .concept-benefits { margin: 0; padding: 70px 18px; }
            .concept-how { padding: 67px 22px; }
            .concept-app { margin: 0; padding: 62px 22px; border-radius: 0; }
            .concept-closing { margin: 0; padding: 66px 20px; }
            .concept-footer { padding: 18px 16px; }
        }
        /* Identidade experimental Fio: verde petróleo, areia, terracota e sálvia. */
        body:has(.concept-page) { --navy: #173b38; --navy-2: #244e48; --lime: #c9785d; --concept-green: #4e7164; background: #f5f1e8; color: #203330; }
        .concept-page { color: #203330; }
        .landing-brand { color: #173b38; }
        .landing-brand small { color: #8a9c8d; }
        .landing-mark { background: #173b38; color: #e7b293; border-radius: 50%; font: italic 800 20px Georgia, serif; }
        .landing-nav { background: #fffdf8ed; }
        .landing-nav-links a, .landing-login { color: #50675e; }
        .landing-nav-links a:hover, .landing-login:hover { color: #c9785d; }
        .landing-nav-cta, .concept-button { background: #c9785d; color: #fffaf5; box-shadow: 0 7px 21px #a75b4433; }
        .landing-nav-cta:hover, .concept-button:hover { background: #ad6049; color: #fff; }
        .concept-hero { background: radial-gradient(ellipse at 80% 40%, #315b51 0%, transparent 43%), linear-gradient(118deg, #173b38 0%, #173b38 51%, #244e48 100%); }
        .concept-hero::before { background-image: radial-gradient(#dfad8d 0.55px, transparent 0.55px); }
        .concept-hero .concept-kicker { border-color: #e7b29355; color: #efc0a4; background: #e7b29312; box-shadow: 0 0 25px #c9785d12; }
        .concept-copy h2 span { color: #e9ad8d; }
        .concept-promises i { color: #e9ad8d; }
        .concept-audience { background: #fffdf8; }
        .concept-audience b { border-color: #e8e1d6; background: #fffdf9; color: #536960; box-shadow: 0 3px 12px #173b3808; }
        .concept-benefits { background: linear-gradient(180deg, #f1eee6 0%, #f7f4ed 100%); }
        .concept-section-heading .concept-kicker, .concept-kicker { color: #718d7c; }
        .concept-section-heading h2 { color: #173b38; }
        .concept-section-heading > p:last-child, .benefit-card p { color: #697b71; }
        .benefit-card { border-color: #e8e1d6; background: #fffdf9; box-shadow: 0 10px 30px #173b3808; }
        .benefit-card h3 { color: #203b35; }
        .benefit-icon { background: #c9785d; color: #fffaf5; }
        .concept-how-intro h2 { color: #173b38; }
        .concept-how-intro h2 span { color: #c9785d; }
        .concept-steps, .concept-steps article { border-color: #e6ded2; }
        .concept-steps article > span { color: #c9785d; }
        .concept-steps h3 { color: #294b43; }
        .concept-steps p { color: #6f7f75; }
        .concept-app { background: #e8eee7; }
        .concept-text-link { color: #a85e49; }
        .concept-closing { background: linear-gradient(118deg, #173b38, #244e48); }
        .concept-closing .concept-kicker { color: #e9ad8d; }
        .concept-footer { background: #f5f1e8; }

        .concept-page > .salon-feature {
            --salon-ink: #173b38;
            --salon-sand: #f5f1e8;
            --salon-accent: #c9785d;
            display: grid;
            grid-template-columns: minmax(0, 45fr) minmax(0, 55fr);
            background: var(--salon-sand);
            color: var(--salon-ink);
            min-height: calc(100vh - var(--landing-nav-height));
            padding: 0;
            overflow: hidden;
        }
        @supports (height: 100dvh) {
            .concept-page > .salon-feature { min-height: calc(100dvh - var(--landing-nav-height)); }
        }
        .salon-feature-copy {
            padding: clamp(40px, 6vw, 88px) clamp(24px, 4vw, 62px);
            padding-left: max(6vw, calc((100vw - 1160px) / 2));
            align-self: center;
        }
        .salon-feature-copy h1 {
            margin: 0;
            font-size: clamp(38px, 4.3vw, 68px);
            line-height: 1.06;
            letter-spacing: -.06em;
            text-wrap: balance;
        }
        .salon-feature-copy p { margin: 18px 0 26px; color: #50675e; font-size: clamp(16px, 1.5vw, 19px); line-height: 1.55; }
        .salon-feature-copy .salon-feature-kicker { margin: 0 0 14px; color: var(--salon-ink); font-size: 12px; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; }
        .salon-feature-promises { display: flex; flex-wrap: wrap; gap: 10px 18px; margin: 22px 0 0; padding: 0; list-style: none; color: #50675e; font-size: 13px; }
        .salon-feature-promises span { color: var(--salon-ink); font-weight: 800; }
        .salon-feature-actions { display: flex; flex-wrap: wrap; gap: 12px; }
        .salon-feature-actions a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            min-height: 46px;
            padding: 10px 16px;
            border: 1px solid transparent;
            border-radius: 999px;
            font-size: 14px;
            font-weight: 750;
            text-align: center;
            text-decoration: none;
        }
        .salon-feature-actions .salon-feature-primary { color: #261b17; background: var(--salon-accent); }
        .salon-feature-actions .salon-feature-primary:hover { background: #d58a72; }
        .salon-feature-actions .salon-feature-secondary { color: var(--salon-ink); border-color: var(--salon-ink); }
        .salon-feature-actions .salon-feature-secondary:hover { background: #e8eee7; }
        .salon-feature-actions a:focus-visible { outline: 2px solid var(--salon-ink); outline-offset: 4px; }
        .salon-feature-image { position: relative; overflow: hidden; border-radius: 12% 0 0 17% / 42% 0 0 58%; }
        .salon-feature-image img { position: absolute; inset: 0; display: block; width: 100%; height: 100%; object-fit: cover; object-position: center; }
        @media (max-width: 760px) {
            .concept-page > .salon-feature { grid-template-columns: minmax(0, 1fr); grid-template-rows: auto minmax(clamp(220px, 56vw, 360px), 1fr); }
            .salon-feature-copy { padding: 44px max(22px, 6vw) 32px; }
            .salon-feature-copy h1 { max-width: 15ch; }
            .salon-feature-image { border-radius: 16% 28% 0 0 / 9% 12% 0 0; }
        }

        body:has(.auth-shell) { background: #f5f1e8; color: #203330; }
        body:has(.auth-shell) > header { display: none; }
        body:has(.auth-shell) > main { display: flex; flex-direction: column; justify-content: center; width: 100%; max-width: none; min-height: 100svh; margin: 0; padding: 32px 18px; }
        .auth-shell { width: min(100%, 440px); margin: auto; padding: 30px; border: 1px solid #e6ded2; border-radius: 22px; background: #fffdf9; box-shadow: 0 24px 70px #173b3812; }
        .auth-brand { display: flex; align-items: center; gap: 12px; margin: 0 0 22px; color: #173b38; font-size: 18px; font-weight: 800; letter-spacing: -.03em; text-decoration: none; }
        .auth-brand > span:last-child { display: grid; gap: 2px; }
        .auth-brand small { color: #819286; font-size: 8px; font-weight: 700; letter-spacing: .16em; }
        .auth-mark { width: 42px; height: 42px; border-radius: 50%; background: #173b38; color: #e7b293; font: italic 800 22px Georgia, serif; }
        .auth-shell > .auth-card { margin: 0; padding: 24px 0 0; border: 0; border-top: 1px solid #e9e2d8; border-radius: 0; background: transparent; box-shadow: none; }
        .auth-card h1 { color: #173b38; font-family: system-ui, sans-serif; letter-spacing: -.045em; }
        .auth-card > p { color: #6f7f75; }
        .auth-shell label { color: #304c43; font-size: 13px; }
        .auth-shell input { border-color: #ddd9ce; border-radius: 10px; background: #fff; }
        .auth-shell input:focus { outline-color: #c5d5c7; border-color: #6f907e; }
        .auth-shell button { border-color: #c9785d; border-radius: 10px; background: #c9785d; color: white; }
        .auth-shell button:hover { background: #ad6049; }
        .auth-shell .auth-links { display: flex; justify-content: space-between; flex-wrap: wrap; gap: 10px; margin-top: 19px; }
        .auth-shell .auth-links a { color: #506f62; font-size: 12px; }
        @media (max-width: 520px) { .auth-shell { padding: 24px 20px; border-radius: 18px; } }

        /* Escala tipográfica para leitura confortável em monitor e celular. */
        .concept-page { font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; }
        .concept-page .landing-nav { min-height: var(--landing-nav-height); }
        .landing-brand { font-size: 18px; }
        .landing-brand small { font-size: 9px; }
        .landing-nav-links a, .landing-login { font-size: 14px; }
        .landing-nav-cta { font-size: 14px; padding: 12px 20px; }
        .concept-kicker { font-size: 11px; }
        .concept-hero .concept-kicker { padding: 10px 15px; }
        .concept-copy h2 { font-size: clamp(50px, 4.3vw, 68px); }
        .concept-lede { max-width: 470px; font-size: 18px; line-height: 1.7; }
        .concept-button { padding: 16px 22px; font-size: 15px; }
        .concept-secondary { font-size: 14px; }
        .concept-promises { gap: 20px; font-size: 12px; }
        .concept-promises i { font-size: 14px; }
        .concept-audience > span { font-size: 10px; }
        .concept-audience b { padding: 12px 19px; font-size: 13px; }
        .concept-section-heading { max-width: 650px; }
        .concept-section-heading > p:last-child { font-size: 16px; }
        .benefit-grid { max-width: 1120px; gap: 20px; }
        .benefit-card { min-height: 205px; padding: 26px; }
        .benefit-icon { width: 42px; height: 42px; font-size: 19px; }
        .benefit-card h3 { margin-top: 19px; font-size: 18px; }
        .benefit-card p { font-size: 15px; line-height: 1.65; }
        .concept-how-intro > p:not(.concept-kicker), .concept-app-copy > p:not(.concept-kicker) { font-size: 16px; }
        .concept-steps article { grid-template-columns: 42px 1fr; gap: 18px; padding: 24px 0; }
        .concept-steps article > span { font-size: 13px; }
        .concept-steps h3 { font-size: 18px; }
        .concept-steps p { font-size: 14px; }
        .concept-text-link { font-size: 14px; }
        .panel-header { font-size: 12px; }
        .panel-header b, .panel-body > small { font-size: 10px; }
        .panel-body h3 { font-size: 20px; }
        .panel-line { min-height: 52px; font-size: 12px; }
        .panel-line small, .panel-footer { font-size: 11px; }
        .concept-closing > a:last-child { font-size: 13px; }
        .concept-footer { font-size: 12px; }
        .concept-footer > a:not(.landing-brand) { font-size: 12px; }
        .auth-shell { font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; }
        .auth-brand { font-size: 20px; }
        .auth-brand small { font-size: 9px; }
        .auth-card h1 { font-size: clamp(30px, 7vw, 36px); }
        .auth-card > p { font-size: 15px; line-height: 1.65; }
        .auth-shell label { font-size: 14px; }
        .auth-shell input, .auth-shell button { min-height: 48px; font-size: 15px; }
        .auth-shell .auth-links a { font-size: 13px; }
        @media (max-width: 850px) {
            .landing-nav-links { gap: 18px; }
            .landing-nav-links a, .landing-login { font-size: 13px; }
            .concept-copy h2 { font-size: clamp(44px, 6vw, 58px); }
            .concept-lede { font-size: 16px; }
            .benefit-card { padding: 20px; }
        }
        @media (max-width: 620px) {
            .concept-page { --landing-nav-height: 64px; }
            .landing-brand { font-size: 16px; }
            .landing-brand small { font-size: 8px; }
            .landing-nav-cta { padding: 10px 14px; font-size: 12px; }
            .concept-copy h2 { font-size: clamp(42px, 11vw, 56px); }
            .concept-lede { font-size: 16px; }
            .concept-promises { gap: 10px 14px; font-size: 11px; }
            .concept-audience b { padding: 9px 12px; font-size: 12px; }
            .benefit-card { padding: 17px; }
            .benefit-card h3 { font-size: 16px; }
            .benefit-card p { font-size: 14px; }
            .concept-how-intro > p:not(.concept-kicker), .concept-app-copy > p:not(.concept-kicker) { font-size: 15px; }
            .concept-steps h3 { font-size: 16px; }
            .concept-steps p { font-size: 14px; }
            .panel-line { grid-template-columns: 42px 3px 1fr auto; gap: 7px; font-size: 10px; }
        }
        .workspace-page {
            --workspace-menu-width: 252px; --ws-ink: #233530; --ws-muted: #566862;
            --ws-line: #dfe7e2; --ws-paper: #fff; --ws-soft: #f4f7f5; --ws-accent: #315e4a;
            --ws-accent-hover: #254b3a; --ws-accent-soft: #e8f2ec; --ws-radius: 14px;
            background: #f5f7f6;
        }
        .workspace-page > main { width: min(100% - var(--workspace-menu-width) - 5rem, 76rem); margin: 0 auto 3rem; padding-top: 0; position: relative; left: calc(var(--workspace-menu-width) / 2); }
        .workspace-sidebar, .workspace-dialog { background: var(--ws-paper); color: var(--ws-ink); }
        .workspace-sidebar { position: fixed; inset: 0 auto 0 0; z-index: 2; width: var(--workspace-menu-width); display: flex; flex-direction: column; border-right: 1px solid var(--ws-line); transition: width .2s ease; }
        .workspace-sidebar nav, .workspace-dialog nav { flex: 1; min-height: 0; overflow: auto; overscroll-behavior: contain; padding: 12px 16px 22px; }
        .workspace-menu-header, .workspace-mobile-bar { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 18px 20px; border-bottom: 1px solid var(--ws-line); }
        .workspace-menu-header strong, .workspace-mobile-bar strong { color: inherit; font-size: 1.2rem; letter-spacing: -.03em; }
        .workspace-brand { display: flex; min-width: 0; align-items: center; gap: .65rem; }
        .workspace-brand strong { text-transform: lowercase; }
        .workspace-logo-mark { display: grid; flex: 0 0 34px; width: 34px; height: 34px; place-items: center; border-radius: 10px; background: #c9785d; color: #fff; font-size: 1rem; font-weight: 800; }
        .workspace-sidebar-toggle { display: grid; flex: 0 0 36px; width: 36px; height: 36px; min-height: 36px; place-items: center; padding: 0; border: 1px solid var(--ws-line); border-radius: 8px; color: var(--ws-accent); background: transparent; cursor: pointer; }
        .workspace-sidebar-toggle:hover { background: var(--ws-soft); }
        .workspace-sidebar-toggle svg { width: 18px; height: 18px; transition: transform .2s ease; }
        .workspace-menu-group { margin-bottom: 1rem; }
        .workspace-menu-group > p { margin: 0 0 .45rem; padding: .55rem .65rem .25rem; color: var(--ws-muted); font-size: .68rem; font-weight: 700; letter-spacing: .09em; text-transform: uppercase; }
        .workspace-menu-group ul { display: grid; gap: .2rem; list-style: none; margin: 0; padding: 0; }
        .workspace-menu-group a, .workspace-menu-planned { display: flex; min-width: 0; align-items: center; gap: .75rem; padding: .65rem .75rem; border-radius: 9px; font-size: .9rem; }
        .workspace-menu-group a { color: var(--ws-ink); text-decoration: none; font-weight: 550; }
        .workspace-menu-group a:hover { background: var(--ws-soft); }
        .workspace-menu-group a[aria-current="page"] { background: var(--ws-accent-soft); box-shadow: inset 3px 0 var(--ws-accent); color: var(--ws-accent-hover); font-weight: 700; }
        .workspace-page :is(a, button):focus-visible { outline: 2px solid var(--ws-accent); outline-offset: 2px; }
        .workspace-menu-planned { color: var(--ws-muted); }
        .workspace-menu-planned small { display: block; color: #805542; font-size: .72rem; }
        .workspace-menu-label { min-width: 0; line-height: 1.35; }
        .workspace-menu-icon { display: block; flex: 0 0 19px; width: 19px; height: 19px; opacity: .9; }
        .workspace-mobile-bar { display: none; }
        .workspace-dialog { inset: 0 auto 0 0; margin: 0; padding: 0; height: 100dvh; max-height: none; width: min(88vw, 345px); max-width: none; border: 0; }
        .workspace-dialog[open] { display: flex; flex-direction: column; }
        .workspace-dialog::backdrop { background: #101722b8; }
        .workspace-page:has(.workspace-dialog[open]) { overflow: hidden; }
        .workspace-mobile-bar button, .workspace-dialog .workspace-menu-header button { min-height: 44px; padding: .5rem .7rem; background: #fff; color: #243342; border-color: #cfd7df; }
        .workspace-sidebar-collapsed { --workspace-menu-width: 76px; }
        .workspace-sidebar-collapsed .workspace-sidebar { width: var(--workspace-menu-width); }
        .workspace-sidebar-collapsed .workspace-menu-header { flex-direction: column; gap: .75rem; padding: 14px 10px; }
        .workspace-sidebar-collapsed .workspace-brand strong { display: none; }
        .workspace-sidebar-collapsed .workspace-sidebar-toggle svg { transform: rotate(180deg); }
        .workspace-sidebar-collapsed .workspace-sidebar nav { padding: 12px 8px 20px; }
        .workspace-sidebar-collapsed .workspace-menu-group > p { height: 0; margin: 0; padding: 0; overflow: hidden; opacity: 0; }
        .workspace-sidebar-collapsed .workspace-menu-group ul { padding-top: .35rem; }
        .workspace-sidebar-collapsed .workspace-sidebar .workspace-menu-group a,
        .workspace-sidebar-collapsed .workspace-sidebar .workspace-menu-planned { justify-content: center; padding: .7rem 0; }
        .workspace-sidebar-collapsed .workspace-sidebar .workspace-menu-label { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; }
        .workspace-sidebar-collapsed .workspace-menu-icon { flex-basis: 21px; width: 21px; height: 21px; }
        @media (max-width: 900px) {
            .workspace-sidebar { display: none; }
            .workspace-mobile-bar { display: flex; position: sticky; top: 0; z-index: 2; background: var(--ws-paper); color: var(--ws-ink); }
            .workspace-page > main { width: min(100% - 2rem, 76rem); left: auto; margin-top: 0; }
        }
        /* Padrão das telas autenticadas: cabeçalho, painéis, formulários e listas. */
        .workspace-page > main { width: min(100% - var(--workspace-menu-width) - 5rem, 76rem); margin-top: 2.25rem; }
        .workspace-page main > h1 { margin: 0; color: var(--ws-ink); font: 700 clamp(1.8rem, 3vw, 2.55rem)/1.12 system-ui, sans-serif; letter-spacing: -.045em; }
        .workspace-page main > p { max-width: 68ch; margin: .65rem 0 1.4rem; color: var(--ws-muted); }
        .workspace-page section { margin: 1.25rem 0; padding: clamp(1.1rem, 2.5vw, 1.65rem); border: 1px solid var(--ws-line); border-radius: 16px; background: var(--ws-paper); box-shadow: 0 8px 28px #173b3808; }
        .workspace-page section h2 { margin: 0 0 1rem; color: var(--ws-ink); font-size: 1.12rem; letter-spacing: -.02em; }
        .workspace-page main form { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; align-items: end; }
        .workspace-page main label { min-width: 0; gap: .4rem; color: #40574e; font-size: .875rem; font-weight: 650; }
        .workspace-page main input:not([type=checkbox]), .workspace-page main select, .workspace-page main textarea { width: 100%; min-height: 46px; padding: .68rem .8rem; border: 1px solid #d8ded7; border-radius: 9px; background: #fff; color: var(--ws-ink); font: inherit; }
        .workspace-page main textarea { min-height: 110px; resize: vertical; }
        .workspace-page main :is(input, select, textarea):focus-visible { outline: 3px solid #c9785d30; border-color: var(--ws-accent); }
        .workspace-page main button { min-height: 44px; border-radius: 9px; background: var(--ws-accent); border-color: var(--ws-accent); color: #fffaf5; }
        .workspace-page main button:hover { background: var(--ws-accent-hover); }
        .workspace-page main form > button { grid-column: 1 / -1; }
        .workspace-page .workspace-heading { display: flex; flex-wrap: wrap; align-items: end; justify-content: space-between; gap: 1rem; margin-bottom: 1.4rem; }
        .workspace-page .workspace-heading p { margin: .5rem 0 0; color: var(--ws-muted); }
        .workspace-page .workspace-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.25rem; align-items: start; }
        .workspace-page .workspace-grid > section { margin: 0; }
        .workspace-page .workspace-summary { display: flex; flex-wrap: wrap; gap: .6rem; margin-top: 1rem; }
        .workspace-page .workspace-summary span { padding: .45rem .75rem; border: 1px solid var(--ws-line); border-radius: 999px; color: #50675e; background: #fff; font-size: .8rem; }
        .workspace-page .entries { margin: 0; }
        .workspace-page .entries li { padding: .9rem 0; border-color: var(--ws-line); }
        .workspace-page .entries li:last-child { border-bottom: 0; padding-bottom: 0; }
        .workspace-page .actions button { min-height: 38px; padding: .45rem .8rem; }
        .workspace-page main .actions form { display: block; }
        .workspace-page .button-secondary { background: #fffdf9; color: var(--ws-ink); border-color: #d8ded7; }
        .workspace-page .button-secondary:hover { background: var(--ws-soft); }
        .workspace-page .workspace-overline { margin: 0 0 .45rem; color: #839188; font-size: .7rem; font-weight: 800; letter-spacing: .14em; }
        .workspace-page .workspace-date, .workspace-page .workspace-count { display: inline-flex; align-items: center; min-height: 36px; padding: .45rem .75rem; border: 1px solid var(--ws-line); border-radius: 999px; color: #53695f; background: #fff; font-size: .78rem; font-weight: 650; white-space: nowrap; }
        .workspace-page .workspace-section-heading { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; margin-bottom: .75rem; }
        .workspace-page .workspace-section-heading h2 { margin: 0; }
        .workspace-page .workspace-appointments li { display: grid; grid-template-columns: 64px minmax(0, 1fr) auto; gap: 1rem; align-items: center; }
        .workspace-page .workspace-appointments time { color: #38564a; font-variant-numeric: tabular-nums; font-weight: 750; }
        .workspace-page .workspace-appointment-person { display: flex; align-items: center; gap: .75rem; min-width: 0; }
        .workspace-page .workspace-appointment-avatar { position: relative; display: grid; place-items: center; flex: 0 0 40px; width: 40px; height: 40px; overflow: hidden; border-radius: 50%; background: #e8f1eb; color: #315e4a; font-size: .85rem; font-weight: 750; }
        .workspace-page .workspace-appointment-avatar img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
        .workspace-page .workspace-appointment-details { display: grid; gap: .15rem; min-width: 0; }
        .workspace-page .workspace-appointments .workspace-status { justify-self: start; white-space: nowrap; }
        .workspace-page .workspace-appointments small { color: var(--ws-muted); }
        .workspace-page .workspace-status { color: #477957; font-size: .78rem; font-weight: 650; }
        .workspace-page .workspace-empty { color: var(--ws-muted); }
        .workspace-page .workspace-appointments li.workspace-empty { display: block; grid-column: 1 / -1; width: 100%; }
        .workspace-page .workspace-account-actions { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .85rem; }
        .workspace-page .workspace-action-card { display: flex; align-items: center; justify-content: space-between; gap: 1rem; min-height: 82px; padding: 1rem; border: 1px solid var(--ws-line); border-radius: 11px; color: var(--ws-ink); background: #fff; text-decoration: none; }
        .workspace-page .workspace-action-card > span:first-child { display: grid; gap: .35rem; }
        .workspace-page .workspace-action-card small { color: var(--ws-muted); font-size: .8rem; }
        .workspace-page .workspace-action-card:hover { border-color: #c6d5c9; background: #fbfcf9; }
        .workspace-page .workspace-signout form { flex: 0 0 auto; }
        .workspace-page .workspace-signout form > button { width: auto; }
        .workspace-page > main { color: var(--ws-ink); }
        .workspace-page .workspace-topbar { min-height: 62px; display: flex; align-items: center; justify-content: space-between; gap: .75rem; margin-bottom: 1.5rem; padding: .65rem 1rem; border: 1px solid var(--ws-line); border-radius: var(--ws-radius); background: var(--ws-paper); }
        .workspace-page .workspace-breadcrumb { display: flex; flex-wrap: wrap; align-items: center; gap: .55rem; color: #6b7885; font-size: .88rem; }
        .workspace-page .workspace-breadcrumb a { color: #6b7885; text-decoration: none; }
        .workspace-page .workspace-breadcrumb a:hover { color: #315e4a; }
        .workspace-page .workspace-breadcrumb strong { color: #263746; font-weight: 650; }
        .workspace-page .workspace-user { display: flex; align-items: center; gap: .65rem; color: #263746; font-size: .86rem; font-weight: 650; }
        .workspace-page .workspace-avatar { display: grid; place-items: center; width: 34px; height: 34px; border-radius: 50%; color: #fff; background: #315e4a; font-size: .8rem; font-weight: 750; }
        .workspace-page main > .workspace-heading { margin-bottom: 1.2rem; }
        .workspace-page .workspace-heading h1 { color: #263746; font-size: clamp(1.65rem, 2.2vw, 2rem); letter-spacing: -.035em; }
        .workspace-page .workspace-heading p { font-size: .93rem; }
        .workspace-page section { padding: clamp(1.1rem, 2vw, 1.5rem); border-radius: var(--ws-radius); border-color: var(--ws-line); box-shadow: 0 2px 5px #23353006; }
        .workspace-page section h2 { color: #263746; font-size: 1.05rem; font-weight: 650; }
        .workspace-page main form { gap: 1rem 1.15rem; }
        .workspace-page main label { gap: .45rem; color: #354757; font-size: .84rem; font-weight: 600; }
        .workspace-page main .field-help { color: #7a8996; font-size: .76rem; font-weight: 400; line-height: 1.4; }
        .workspace-page main .field-error { color: #b23d42; font-size: .76rem; font-weight: 550; line-height: 1.4; }
        .workspace-page main label:has(.field-error) input, .workspace-page main label:has(.field-error) select { border-color: #c9595e; }
        .workspace-page main label:has(.field-error) :is(input, select):focus-visible { outline-color: #c9595e26; border-color: #c9595e; }
        .workspace-page main .workspace-form-heading { margin-bottom: 1rem; }
        .workspace-page main .workspace-form-heading h2 { margin: 0; }
        .workspace-page main .workspace-form-heading p { margin: .4rem 0 0; color: var(--ws-muted); font-size: .83rem; line-height: 1.5; }
        .workspace-page main input:not([type=checkbox]), .workspace-page main select, .workspace-page main textarea { min-height: 42px; padding: .58rem .75rem; border-color: #bac9c1; border-radius: 9px; background-color: #fff; font-size: .9rem; box-shadow: 0 1px 2px #2335300a; }
        .workspace-page main textarea { min-height: 100px; }
        .workspace-page main input::placeholder, .workspace-page main textarea::placeholder { color: #8492a0; }
        .workspace-page main input:disabled, .workspace-page main select:disabled, .workspace-page main textarea:disabled { background: #edf0f2; color: #7a8793; cursor: not-allowed; }
        .workspace-page main :is(input, select, textarea):focus-visible { outline: 3px solid #315e4a38; border-color: var(--ws-accent); }
        .workspace-page main button { min-height: 42px; padding: .55rem 1rem; border-radius: 9px; font-size: .875rem; font-weight: 650; }
        .workspace-page main form > button { justify-self: start; }
        .workspace-page .workspace-grid { gap: 1rem; }
        .workspace-page .workspace-grid > section { border-radius: var(--ws-radius); }
        .workspace-page .workspace-overline { color: #8b98a3; }
        .workspace-page .workspace-date, .workspace-page .workspace-count { border-color: #dce2e6; border-radius: 6px; color: #5b6c7a; }
        .workspace-page .entries li { border-color: #e8ecef; }
        .workspace-page .workspace-status { padding: .25rem .55rem; border-radius: 999px; background: #edf5ee; color: #3f7754; }
        .workspace-page .workspace-action-card { border-radius: 10px; }
        @media (max-width: 900px) { .workspace-page > main { width: min(100% - 2rem, 76rem); margin: 1rem auto 2.5rem; } }
        @media (max-width: 620px) { .workspace-page main form, .workspace-page .workspace-grid, .workspace-page .workspace-account-actions { grid-template-columns: 1fr; } .workspace-page main section { border-radius: 13px; } .workspace-page main form > button { grid-column: auto; width: 100%; } .workspace-page .workspace-appointments li { grid-template-columns: 48px minmax(0, 1fr); gap: .7rem; } .workspace-page .workspace-status { grid-column: 2; } .workspace-page .workspace-signout form > button { width: auto; } }

        .workspace-page .workspace-table-panel { padding: 0; }
        .workspace-table-toolbar, .workspace-table-controls, .workspace-table-actions, .workspace-record-actions {
            display: flex; align-items: center; gap: .75rem;
        }
        .workspace-table-toolbar { flex-wrap: wrap; justify-content: space-between; padding: 1rem 1.25rem; }
        .workspace-page .workspace-table-toolbar h2 { margin: 0; }
        .workspace-table-controls { flex-wrap: wrap; }
        .workspace-page .workspace-table-controls form {
            grid-template-columns: minmax(11rem, 15rem) auto auto; gap: .55rem; align-items: center;
        }
        .workspace-search { position: relative; }
        .workspace-page main .workspace-search input { padding-inline-start: 2.3rem; }
        .workspace-search span {
            position: absolute; inset-inline-start: .85rem; top: 50%; width: 12px; height: 12px;
            transform: translateY(-65%); border: 1.5px solid var(--ws-muted); border-radius: 50%;
            pointer-events: none;
        }
        .workspace-search span::after {
            content: ''; position: absolute; width: 5px; height: 1.5px; inset-inline-end: -4px; bottom: -2px;
            transform: rotate(45deg); background: var(--ws-muted);
        }
        .workspace-page .workspace-table-controls form > button, .workspace-page .workspace-table-actions form > button {
            grid-column: auto; width: auto;
        }
        .workspace-page .workspace-button {
            display: inline-flex; align-items: center; justify-content: center; min-height: 42px;
            padding: .55rem .9rem; border: 1px solid var(--ws-accent); border-radius: 9px;
            background: var(--ws-accent); color: #fff; font-size: .875rem; font-weight: 650; text-decoration: none;
        }
        .workspace-page .workspace-button:hover { background: var(--ws-accent-hover); }
        .workspace-page .workspace-button.button-secondary { border-color: #cfd7df; background: #fff; color: var(--ws-ink); }
        .workspace-page .workspace-button.button-secondary:hover { background: var(--ws-soft); }
        .workspace-table-scroll { overflow-x: auto; border-radius: 0 0 var(--ws-radius) var(--ws-radius); }
        .workspace-table-scroll:focus-visible { outline: 2px solid var(--ws-accent); outline-offset: 3px; }
        .workspace-data-table { width: 100%; min-width: 42rem; border-collapse: collapse; font-size: .875rem; text-align: left; }
        .workspace-data-table :is(th, td) { padding: .85rem 1rem; border-top: 1px solid #e8ecef; vertical-align: middle; }
        .workspace-data-table thead { background: var(--ws-soft); color: #536575; }
        .workspace-data-table thead th { font-size: .8rem; font-weight: 650; }
        .workspace-data-table tbody td { font-variant-numeric: tabular-nums; }
        .workspace-data-table tbody tr:hover { background: #f9fbfa; }
        .workspace-data-table tbody th { width: 36%; overflow-wrap: anywhere; }
        .workspace-data-table .workspace-empty { white-space: normal; }
        .workspace-table-identity { display: flex; align-items: center; gap: .7rem; }
        .workspace-table-identity strong { font-weight: 650; }
        .workspace-table-identity small { display: block; margin-top: .2rem; color: var(--ws-muted); font-size: .8rem; font-weight: 400; }
        .workspace-table-initial {
            display: grid; flex: 0 0 36px; height: 36px; place-items: center; border-radius: 50%;
            background: var(--ws-accent-soft); color: var(--ws-accent); font-size: .8rem; font-weight: 750;
        }
        .workspace-data-table .workspace-status { display: inline-block; white-space: nowrap; }
        .workspace-data-table .workspace-status-inactive { background: #eef0f2; color: #53616d; }
        .workspace-page .workspace-table-actions form { display: block; }
        .workspace-page .workspace-table-actions :is(a, button) { min-height: 34px; padding: .35rem .65rem; }

        .workspace-page main .workspace-record-form { display: block; }
        .workspace-record-form fieldset { min-width: 0; margin: 0 0 1.5rem; padding: 0; border: 0; }
        .workspace-record-form legend {
            box-sizing: border-box; width: 100%; margin: 0 0 1rem; padding: 0 0 .7rem;
            border-bottom: 1px solid var(--ws-line); color: var(--ws-ink); font-weight: 650;
        }
        .workspace-record-fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; }
        .workspace-record-wide { grid-column: 1 / -1; }
        .workspace-page .workspace-record-form [aria-invalid="true"] { border-color: #c9595e; }
        .workspace-record-actions { flex-wrap: wrap; padding-top: 1rem; border-top: 1px solid var(--ws-line); }
        @media (max-width: 620px) {
            .workspace-table-controls, .workspace-page .workspace-table-controls form { width: 100%; }
            .workspace-page .workspace-table-controls form { grid-template-columns: minmax(0, 1fr) auto; }
            .workspace-table-controls .workspace-search { grid-column: 1 / -1; }
            .workspace-data-table .workspace-empty span { display: block; max-width: calc(100vw - 4rem); }
            .workspace-record-fields { grid-template-columns: minmax(0, 1fr); }
        }
        @media (prefers-reduced-motion: reduce) { .workspace-sidebar, .workspace-sidebar-toggle svg { transition: none; } }
    </style>
    <link rel="stylesheet" href="{{ asset('fio-theme.css') }}?v={{ filemtime(public_path('fio-theme.css')) }}">
</head>
<body @hasSection('workspace') class="workspace-page" @endif>
@hasSection('workspace')
    @include('workspace-menu')
@else
    <header>Fio</header>
@endif
<main>
    @hasSection('workspace')
        <div class="workspace-topbar">
            <div class="workspace-breadcrumb"><a href="{{ route('painel') }}">Fio</a><span aria-hidden="true">/</span><strong>@yield('title')</strong></div>
            <div class="workspace-user">
                <span class="workspace-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(request()->user()->nome ?? 'F', 0, 1)) }}</span>
                <span>{{ request()->user()->nome ?? 'Equipe' }}</span>
            </div>
        </div>
    @endif
    @if(session('status'))
        <p role="status" class="notice">{{ session('status') }}</p>
    @endif
    @if($errors->any())
        <ul role="alert" class="errors">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    @endif
    @yield('content')
</main>
</body>
</html>
