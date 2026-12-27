# Changelog

All notable changes to milpa/desktop-app are documented here. This project adheres to
[Semantic Versioning](https://semver.org/) and [Keep a Changelog](https://keepachangelog.com/).

## [0.1.0](https://github.com/getmilpa/agent-workspace/compare/v0.98.0...v0.1.0) (2026-12-27)


### ⚠ BREAKING CHANGES

* DecisionsInboxView::html() no longer takes $principal, and this package conflicts with milpa/orchestrator < 0.12, whose graph:decide still requires the principal the panel no longer sends.
* **plugin:** AgentWorkspacePlugin::COMPONENTS is gone (use declaredComponents(), Surfaces::components() or DeepScreens::components()); the surfaces and DesktopStore are no longer registered in the container; routes() needs milpa/http >= 0.5.
* the config namespace is `workspace` (was `desktop`) and the routes are `/workspace/*`. An app declaring the old namespace refuses to boot and is told the one-line fix.
* `GET /desktop` and nine sibling routes are gone; `milpa/admin` is now a `require`. An app that linked to the page links to the panel's Agent section instead.
* the package is milpa/agent-workspace, every Milpa\DesktopApp\ class is Milpa\AgentWorkspace\, DesktopAppPlugin is AgentWorkspacePlugin, the plugin's registered name is AgentWorkspace, and the capability id is agent-workspace providing [agent-workspace]. See UPGRADING.md.

### Features

* a command the workspace prints carries the way to reach the house (greenhouse decisions/0560) ([#118](https://github.com/getmilpa/agent-workspace/issues/118)) ([d9896f3](https://github.com/getmilpa/agent-workspace/commit/d9896f3794df1ce08afb10e1b18e4749339dd287))
* a graph's card says, to whoever is looking, which options they may take ([#126](https://github.com/getmilpa/agent-workspace/issues/126)) ([3f420bd](https://github.com/getmilpa/agent-workspace/commit/3f420bdcca1bf682510b8cba3268465829656f2a))
* a live event feed — plugins push shell changes to the browser over SSE ([dd5aba3](https://github.com/getmilpa/agent-workspace/commit/dd5aba320beda47d5e7eb9d1276bb04a338e37b5))
* a person admits a built verb from the panel, seeing its contract (greenhouse decisions/0590, 0597) ([#128](https://github.com/getmilpa/agent-workspace/issues/128)) ([5d209b2](https://github.com/getmilpa/agent-workspace/commit/5d209b22d66e960daad4befb112bd11506aa9ac9))
* a person takes one admission back from the panel (greenhouse decisions/0590) ([#130](https://github.com/getmilpa/agent-workspace/issues/130)) ([fb7e486](https://github.com/getmilpa/agent-workspace/commit/fb7e486a5442a4bb1ef5069da9498f54d2554e8b))
* a person's own conversation is told what it cannot do — dimmed, with its why (greenhouse decisions/0609) ([#139](https://github.com/getmilpa/agent-workspace/issues/139)) ([8851851](https://github.com/getmilpa/agent-workspace/commit/8851851bd44ce55deedf2e5946477b36e0251d80))
* a Skills surface — the skills the agent carries, and who may invoke each ([#77](https://github.com/getmilpa/agent-workspace/issues/77)) ([dc9784d](https://github.com/getmilpa/agent-workspace/commit/dc9784da6544f129dcd4897432c8d924da632e79))
* a surface that cannot write headers can still open the live feed ([#28](https://github.com/getmilpa/agent-workspace/issues/28)) ([33b2d05](https://github.com/getmilpa/agent-workspace/commit/33b2d0553dd6783f20cb27c849004aaa6a93d81a))
* **admin:** the Agent section says which session it is, and the status bar stops lying ([#45](https://github.com/getmilpa/agent-workspace/issues/45)) ([477851c](https://github.com/getmilpa/agent-workspace/commit/477851cdab574d78c73da2f097bbdb51320c76ca))
* **admin:** the deep screens are sections under Agent, behind its gear ([#41](https://github.com/getmilpa/agent-workspace/issues/41)) ([d441942](https://github.com/getmilpa/agent-workspace/commit/d4419424c63a3164b7de0378027df6e994133096))
* all wireframe screens on real data — Auth, Work board, Audit, sessions, counters (evidence/0482) ([c1e8519](https://github.com/getmilpa/agent-workspace/commit/c1e85190fb2159c25127d5d5c6a010f7285155c6))
* composer commands — /goal, /mode, /help and user-invocable skills; the mode chip reaches the session ([#83](https://github.com/getmilpa/agent-workspace/issues/83)) ([dd849a1](https://github.com/getmilpa/agent-workspace/commit/dd849a101657e6369e6fd69a458ec3aaac15cbb7))
* **composer:** declare the type that makes the capability discoverable ([#17](https://github.com/getmilpa/agent-workspace/issues/17)) ([54876d1](https://github.com/getmilpa/agent-workspace/commit/54876d183c63a1687d09019390423660d72f4ce2))
* conversation message pass — verdict rides the tool row, agent gets a system-toned bubble ([#70](https://github.com/getmilpa/agent-workspace/issues/70)) ([06dc720](https://github.com/getmilpa/agent-workspace/commit/06dc720fc846ed6700e25e61c5915eb3b787ce16))
* **conversation:** the session is inhabited from anywhere, and its request is painted ([#32](https://github.com/getmilpa/agent-workspace/issues/32)) ([38ec3c5](https://github.com/getmilpa/agent-workspace/commit/38ec3c5abedd7727df303ea756c7b2cd6ddf81c6))
* **conversation:** the turn is the unit of the thread ([#30](https://github.com/getmilpa/agent-workspace/issues/30)) ([3ecfa86](https://github.com/getmilpa/agent-workspace/commit/3ecfa866f96fe008941db2f107272f8f5ba0411c))
* **decisions:** run a declared sequence from the inbox, and answer its pause in place ([#7](https://github.com/getmilpa/agent-workspace/issues/7)) ([9a4e1e6](https://github.com/getmilpa/agent-workspace/commit/9a4e1e61046c1f58e3fa9ccf28b9fb52b82cb034))
* declare the plugin in the manifest, so enabling the capability wires it ([#23](https://github.com/getmilpa/agent-workspace/issues/23)) ([feebdd9](https://github.com/getmilpa/agent-workspace/commit/feebdd9a37f17c875a95793befbd97b9f334cfa1))
* desktop polish — theme persists, inbox goes live, export shows the token budget, interrupted runs are flagged ([#75](https://github.com/getmilpa/agent-workspace/issues/75)) ([773aa38](https://github.com/getmilpa/agent-workspace/commit/773aa38da429f4ac28f09cc65232220ba3169856))
* **desktop:** a person sees what a promotion lands before answering it (greenhouse decisions/0628) ([#152](https://github.com/getmilpa/agent-workspace/issues/152)) ([960c05b](https://github.com/getmilpa/agent-workspace/commit/960c05b40755b0316cbef74cd82add24d3670612))
* **desktop:** the Desktop as the admin's guest — embed mode and the Agent section ([#87](https://github.com/getmilpa/agent-workspace/issues/87)) ([67fddfe](https://github.com/getmilpa/agent-workspace/commit/67fddfe3998833b6668d9f2bd4368381fac2163d))
* **desktop:** the Desktop behind the same door — desktop.middleware, assets exempt, a shell that knows it was shut ([#85](https://github.com/getmilpa/agent-workspace/issues/85)) ([835e629](https://github.com/getmilpa/agent-workspace/commit/835e6295bcff0538153a48968525bd9e14515f68))
* **electron:** the native window opens the panel, not a second shell ([#47](https://github.com/getmilpa/agent-workspace/issues/47)) ([a5c3f78](https://github.com/getmilpa/agent-workspace/commit/a5c3f78776225a785160fe8a9f9f9768701b9870))
* **events:** the manifest names the holder, so a process that builds nothing still knows the events ([#15](https://github.com/getmilpa/agent-workspace/issues/15)) ([40a66d1](https://github.com/getmilpa/agent-workspace/commit/40a66d129deead85225d0275a2c366afd8dcfe14))
* **events:** the workspace declares every event it dispatches ([#13](https://github.com/getmilpa/agent-workspace/issues/13)) ([432d735](https://github.com/getmilpa/agent-workspace/commit/432d7359eee68a32d1a2c858e0afb9e318582ae6))
* every conversation message is a Milpa Component (user, tool, task, system) ([#54](https://github.com/getmilpa/agent-workspace/issues/54)) ([23cb7ec](https://github.com/getmilpa/agent-workspace/commit/23cb7ec5b08de9db353b08e1ce9740289ad92e7c))
* implement the canonical Desktop wireframes with the real @milpa/design system (evidence/0479) ([5ed5120](https://github.com/getmilpa/agent-workspace/commit/5ed5120b8f150ff6e6ae0b2217c4460682016226))
* legible tool calls + a result-claim message ([#60](https://github.com/getmilpa/agent-workspace/issues/60)) ([220f6e6](https://github.com/getmilpa/agent-workspace/commit/220f6e647ffdf5b0751a9c8e78332c7cc1b8c860))
* **live:** persistent, derived and linked signals in the Desktop ([#32](https://github.com/getmilpa/agent-workspace/issues/32)) ([f56cf3f](https://github.com/getmilpa/agent-workspace/commit/f56cf3f70bb227ae863184715daa42aad89b57d9))
* **live:** the composer component emits before/after render events for plugins to extend ([#24](https://github.com/getmilpa/agent-workspace/issues/24)) ([aa85104](https://github.com/getmilpa/agent-workspace/commit/aa85104cb38dea2e471b107bc52445e51419cad1))
* **live:** the composer mode and the topbar mode are one shared signal ([#30](https://github.com/getmilpa/agent-workspace/issues/30)) ([290cda4](https://github.com/getmilpa/agent-workspace/commit/290cda4cbcd28f0ee11bcf2a91991c27e7b3f269))
* **live:** the composer uses the framework's remote field runtime (no Desktop JS) ([#28](https://github.com/getmilpa/agent-workspace/issues/28)) ([e1512cd](https://github.com/getmilpa/agent-workspace/commit/e1512cdef20a214e005db559ef338a5f81a3dd0d))
* **live:** wire the composer to the live endpoint — blur validates and re-paints a sibling (end to end) ([#26](https://github.com/getmilpa/agent-workspace/issues/26)) ([39103bb](https://github.com/getmilpa/agent-workspace/commit/39103bb76e3c1233c1638b4fed7b897ed31422fd))
* milpa/desktop-app — a Milpa app serves its own shell (decisions/0188) ([4fb0e78](https://github.com/getmilpa/agent-workspace/commit/4fb0e78c0447be35c466a4fa3722dc7d1d4c04c4))
* milpa/desktop-app becomes milpa/agent-workspace ([befc063](https://github.com/getmilpa/agent-workspace/commit/befc063a527eb1bcfcb59cb92e0cf27d6bc36b42))
* **model:** the model list comes from the endpoint, and the composer has a chip that switches it ([#61](https://github.com/getmilpa/agent-workspace/issues/61)) ([efa80e4](https://github.com/getmilpa/agent-workspace/commit/efa80e4dc14ef7da4471cdb75a7b6f1f968c61a1))
* mutation and persistence — save settings, create sessions, round-trip to disk (evidence/0483) ([91a1a12](https://github.com/getmilpa/agent-workspace/commit/91a1a12adeb87492a65c4c634389505ed2adb661))
* open server-recognized panel tasks (greenhouse 0406/0724) ([#91](https://github.com/getmilpa/agent-workspace/issues/91)) ([73f76b7](https://github.com/getmilpa/agent-workspace/commit/73f76b7a7c3edc546e86591e459f5a63c765476f))
* **panel:** give the resident a seat from the inbox, and show the seats you answer for (greenhouse 0499) ([#100](https://github.com/getmilpa/agent-workspace/issues/100)) ([f6160a5](https://github.com/getmilpa/agent-workspace/commit/f6160a540b2fe73c9066fe812208ab2659ab1f2e))
* **panel:** mount the composer's and Settings' own doors (greenhouse 0497) ([#97](https://github.com/getmilpa/agent-workspace/issues/97)) ([4f9ccf0](https://github.com/getmilpa/agent-workspace/commit/4f9ccf024d4b00498532f733906f11ff364c4aed))
* **panel:** mount the inbox's own doors to answer, run and decide (greenhouse 0495) ([#95](https://github.com/getmilpa/agent-workspace/issues/95)) ([2771ec7](https://github.com/getmilpa/agent-workspace/commit/2771ec7fd1d47632e42bfc33b4e2f3dc3d6d3d54))
* **panel:** show the seats you enrolled and grant what they were refused ([#93](https://github.com/getmilpa/agent-workspace/issues/93)) ([205a385](https://github.com/getmilpa/agent-workspace/commit/205a385f6c913011283c5ab17300a4986bc1e33b))
* **panel:** the house's closure verdict is shown where the work is read ([#105](https://github.com/getmilpa/agent-workspace/issues/105)) ([6ad621a](https://github.com/getmilpa/agent-workspace/commit/6ad621adc5186180aaac204581ff185e4337720d))
* **plugin:** keep only the registrations somebody reads, declare routes by verb, one list for the components ([3cfb8e8](https://github.com/getmilpa/agent-workspace/commit/3cfb8e89c0d86118a81d50cc608876bd9105254b))
* **preview:** open host screen draft review from the panel ([f4e9749](https://github.com/getmilpa/agent-workspace/commit/f4e97490618380e39fbbf876b7ca80ee0d7c1ba7))
* **preview:** open host screen draft review from the panel ([8465542](https://github.com/getmilpa/agent-workspace/commit/84655423abd516d9d1ba0f3edcb637a313fc486f))
* read versioned session records in the workspace ([#162](https://github.com/getmilpa/agent-workspace/issues/162)) ([e60f270](https://github.com/getmilpa/agent-workspace/commit/e60f270ab8a93287db5c0a717d29c526dc289b88))
* run agent turns over HTTP with a live, collapsible thinking block ([#48](https://github.com/getmilpa/agent-workspace/issues/48)) ([0075eaa](https://github.com/getmilpa/agent-workspace/commit/0075eaaf6a044e67dcd3a6ac9414337bc9130b03))
* session counters are shared signals, projected live to every UI element ([#58](https://github.com/getmilpa/agent-workspace/issues/58)) ([eb2ff6f](https://github.com/getmilpa/agent-workspace/commit/eb2ff6f4eec6fe861a858c3b4ac2e972297fbbbc))
* **session:** every surface reads the named session from the ledger ([#11](https://github.com/getmilpa/agent-workspace/issues/11)) ([8528efe](https://github.com/getmilpa/agent-workspace/commit/8528efebe3854b56c9a4217909d213e67d960e61))
* **session:** the session lives in the URL and the thread is replayed from the ledger ([#9](https://github.com/getmilpa/agent-workspace/issues/9)) ([1f803a7](https://github.com/getmilpa/agent-workspace/commit/1f803a7154165c2e552c3307fb45145246be858f))
* **settings:** the screen accepts a provider key, in the shape Rod chose ([#55](https://github.com/getmilpa/agent-workspace/issues/55)) ([7aaa3ba](https://github.com/getmilpa/agent-workspace/commit/7aaa3ba120790854a1002ff89ddcca82dfbf2f20))
* **shell:** sticky composer, a typed message stream, real state, and session export ([#20](https://github.com/getmilpa/agent-workspace/issues/20)) ([32464ad](https://github.com/getmilpa/agent-workspace/commit/32464adb06cf615c99b8bcd08c4cde2d83f6ea9c))
* **shell:** the composer field is a milpa/live component — Milpa Components as the UI substrate ([#22](https://github.com/getmilpa/agent-workspace/issues/22)) ([684a04d](https://github.com/getmilpa/agent-workspace/commit/684a04d7fa77ea638f38ad3b7e866fd53147a81f))
* **shell:** wire the shell's interaction layer and brand it ([#18](https://github.com/getmilpa/agent-workspace/issues/18)) ([157a8a2](https://github.com/getmilpa/agent-workspace/commit/157a8a2e63a3e06c8b3ed6699bd3db2526da00bb))
* show native delivery evidence in the agent workspace ([#87](https://github.com/getmilpa/agent-workspace/issues/87)) ([295c65a](https://github.com/getmilpa/agent-workspace/commit/295c65aaa05b412a31e016b6466e62b74ad1a38f))
* specialist agent roles, and a live preview of declared screens ([#79](https://github.com/getmilpa/agent-workspace/issues/79)) ([b9c803e](https://github.com/getmilpa/agent-workspace/commit/b9c803eccb81a423133437038b8296b2cee435af))
* **stack:** the Mercure hub names its signature, and an embedded hub declares no container ([#102](https://github.com/getmilpa/agent-workspace/issues/102)) ([724cd36](https://github.com/getmilpa/agent-workspace/commit/724cd363fff96b5e317529264120026a5e43c25e))
* the /desktop page is retired — the panel is the workspace ([#65](https://github.com/getmilpa/agent-workspace/issues/65)) ([8c4b80a](https://github.com/getmilpa/agent-workspace/commit/8c4b80a40a34d97f653f3f0dbd18cad9054d6942))
* the Activity tab is a pure Milpa Component ([#42](https://github.com/getmilpa/agent-workspace/issues/42)) ([aad14fa](https://github.com/getmilpa/agent-workspace/commit/aad14fa78619134b5ab6afb3b4c9f1b2621b43b9))
* the agent message is a component with foot tools (copy, regenerate) ([#52](https://github.com/getmilpa/agent-workspace/issues/52)) ([e42ff9d](https://github.com/getmilpa/agent-workspace/commit/e42ff9d16c0f8ea288f287918f95aa238bc87c35))
* the Capabilities pane shows installed + available, and installs with a click ([#71](https://github.com/getmilpa/agent-workspace/issues/71)) ([6a9ed93](https://github.com/getmilpa/agent-workspace/commit/6a9ed93011f467865f52cd5d3428942068e0ee3f))
* the cards say when a capability is in works, whose permit admitting closes, what a grant suspends and how far it reaches (greenhouse decisions/0590, 0602) ([#136](https://github.com/getmilpa/agent-workspace/issues/136)) ([b7cdc21](https://github.com/getmilpa/agent-workspace/commit/b7cdc210ae43986a2bc1724a931d21d7f3994468))
* the composer says why it cannot drive the agent — the scope it lacks and how to get it (greenhouse decisions/0609) ([#147](https://github.com/getmilpa/agent-workspace/issues/147)) ([e677ed4](https://github.com/getmilpa/agent-workspace/commit/e677ed42f85f66e7a05ed1b09f7b41ae91cc6a55))
* the composer's floating Context and Session panels (wireframe 3a, evidence/0485) ([2c13270](https://github.com/getmilpa/agent-workspace/commit/2c13270caaef7b332a2b7b25f1e022c10830f2b0))
* the consent gate as a reactive component — agent asks, human approves at a real origin (evidence/0477) ([8ad3547](https://github.com/getmilpa/agent-workspace/commit/8ad35479e38fda033e09ca51aa29def8eedf52f9))
* the consent gate is a pure Milpa Component (shell migration complete) ([#46](https://github.com/getmilpa/agent-workspace/issues/46)) ([2f8db42](https://github.com/getmilpa/agent-workspace/commit/2f8db4210d513f396e1df9f1a43842b6bef38d94))
* the Context tab is a pure Milpa Component ([#44](https://github.com/getmilpa/agent-workspace/issues/44)) ([6bd02fa](https://github.com/getmilpa/agent-workspace/commit/6bd02fac6231b2bbb4a2824c419e2f199f81315f))
* the conversation is a component; minimalist composer with a token count ([#56](https://github.com/getmilpa/agent-workspace/issues/56)) ([f174eb0](https://github.com/getmilpa/agent-workspace/commit/f174eb028ea85fa6d3e00351058dbc627b5a8108))
* the data seam — screens read real runtime data, and a Capabilities screen (evidence/0481) ([08f1700](https://github.com/getmilpa/agent-workspace/commit/08f1700e3b03d93373b3eeee36d0fcfade639330))
* the decisions inbox answers a declared graph, not only an agent's session ([#95](https://github.com/getmilpa/agent-workspace/issues/95)) ([e4f9236](https://github.com/getmilpa/agent-workspace/commit/e4f9236e1ac76fe3d9d2e57befb07424add3ee48))
* the Decisions pane is a live cross-session inbox of parked questions ([#73](https://github.com/getmilpa/agent-workspace/issues/73)) ([7a434eb](https://github.com/getmilpa/agent-workspace/commit/7a434ebc23d342101e3f10e8fbda2d6c8a89af31))
* the Desktop declares the components it brings ([#102](https://github.com/getmilpa/agent-workspace/issues/102)) ([9d4958b](https://github.com/getmilpa/agent-workspace/commit/9d4958b5ddf15f47608d9b6acde19b7f51f2a36e))
* the Desktop declares the Mercure hub it needs (StackProviderInterface) ([#81](https://github.com/getmilpa/agent-workspace/issues/81)) ([f05a449](https://github.com/getmilpa/agent-workspace/commit/f05a4494feda6c968b3d71db30699cb625a8418e))
* the live feed is a continuous SSE stream, not short-poll (evidence/0473) ([769a3d6](https://github.com/getmilpa/agent-workspace/commit/769a3d6914fcefa6f4712cdc741b0763153be575))
* the main tablist is a pure Milpa Component ([#38](https://github.com/getmilpa/agent-workspace/issues/38)) ([cda7189](https://github.com/getmilpa/agent-workspace/commit/cda71899ab67fcae1c25adce69b97c1c1996f0d7))
* the Milpa Desktop dashboard — the whole UI as reactive Milpa components (evidence/0478) ([e6312ff](https://github.com/getmilpa/agent-workspace/commit/e6312ff46b98feee31dae77f0bc296ded2fbeff5))
* the package stops calling itself «desktop» where a person reads it ([#68](https://github.com/getmilpa/agent-workspace/issues/68)) ([32f4533](https://github.com/getmilpa/agent-workspace/commit/32f45336b53ba05b76c29afc2ed269d90ffb31b8))
* the room says when it is running degraded ([#26](https://github.com/getmilpa/agent-workspace/issues/26)) ([8a95b47](https://github.com/getmilpa/agent-workspace/commit/8a95b47f107133943f2adfe6f4796c3b41543141))
* the Settings action declares that it does not save ([#106](https://github.com/getmilpa/agent-workspace/issues/106)) ([b17181c](https://github.com/getmilpa/agent-workspace/commit/b17181c4cc8717b9730619b30e4691b2c23ba388))
* the Settings screen — same shell, mui components (wireframe 2c, evidence/0480) ([a96f41f](https://github.com/getmilpa/agent-workspace/commit/a96f41f4b2ff2f7a0bbc77ebe718bf10e6eb23e6))
* the shell is a reactive renderer — a client component runtime driven by the live feed (evidence/0476) ([a302db6](https://github.com/getmilpa/agent-workspace/commit/a302db68bb9f2de7ece5d633ee2516c901c66d77))
* the shell is extensible — other plugins contribute UI through an event ([ac50b9b](https://github.com/getmilpa/agent-workspace/commit/ac50b9b53900f454db9424041d0ace9182ecf212))
* the sidebar is a pure Milpa Component ([#34](https://github.com/getmilpa/agent-workspace/issues/34)) ([69bb6ff](https://github.com/getmilpa/agent-workspace/commit/69bb6ff38b1e7c49cb2ae8104a9175d1dc819dfd))
* the status bar shows the real provider token count, not an estimate ([#64](https://github.com/getmilpa/agent-workspace/issues/64)) ([ac62a2c](https://github.com/getmilpa/agent-workspace/commit/ac62a2c293216cb025ac967167e2e3e8a307de73))
* the tab named Context shows the context ([#76](https://github.com/getmilpa/agent-workspace/issues/76)) ([fc96489](https://github.com/getmilpa/agent-workspace/commit/fc96489bd7510b9be1051aca52e7853f919e589d))
* the thinking block breathes while the model reasons, then settles ([#68](https://github.com/getmilpa/agent-workspace/issues/68)) ([e8802ac](https://github.com/getmilpa/agent-workspace/commit/e8802ac14f29df4d794a1ff36fc4e93a9e710795))
* the thinking block is a real Milpa Component (conversation-as-components arc) ([#50](https://github.com/getmilpa/agent-workspace/issues/50)) ([5ecbe5e](https://github.com/getmilpa/agent-workspace/commit/5ecbe5e3f66ee2cb9f3f5ef5f8479c3b7d9f8860))
* the topbar is a pure Milpa Component ([#36](https://github.com/getmilpa/agent-workspace/issues/36)) ([c32f23d](https://github.com/getmilpa/agent-workspace/commit/c32f23dd422f2319c723133a25b9ee605ce1b3f2))
* the Work board is a pure Milpa Component ([#40](https://github.com/getmilpa/agent-workspace/issues/40)) ([886b5ca](https://github.com/getmilpa/agent-workspace/commit/886b5ca4da8a8e2a13395e69ed8e7f253dd33cb3))
* **views:** no behaviour left inline — the conversation, the composer, the turn and every screen are declared modules ([#91](https://github.com/getmilpa/agent-workspace/issues/91)) ([ded9fef](https://github.com/getmilpa/agent-workspace/commit/ded9fef495be757027f8db7e5aee829c7a739d02))
* **views:** the Agent is composed inside the panel — the iframe of 0210 is deleted ([#93](https://github.com/getmilpa/agent-workspace/issues/93)) ([acab135](https://github.com/getmilpa/agent-workspace/commit/acab1358768124c8f2a229792ec0e7e727c6e63c))
* **views:** the shell emits one runtime through LiveBoot, and eight surfaces become client modules ([#89](https://github.com/getmilpa/agent-workspace/issues/89)) ([ec9a43c](https://github.com/getmilpa/agent-workspace/commit/ec9a43c4b3fc138a0886d364d0263e7151c2dcdf))
* what a session rehearsed and did not apply is said beside the verdict (greenhouse decisions/0605) ([#143](https://github.com/getmilpa/agent-workspace/issues/143)) ([218e488](https://github.com/getmilpa/agent-workspace/commit/218e488a747def9bdc2d7d7690660ca386076f68))
* what the house decides reaches the panel by push, and by a poll when there is no hub (greenhouse decisions/0563) ([#120](https://github.com/getmilpa/agent-workspace/issues/120)) ([928ea16](https://github.com/getmilpa/agent-workspace/commit/928ea1613a69e3015de7d7377963bd7e0d4c6901))
* wire the live feed to a Mercure hub — the poll is gone when a hub is configured (evidence/0475) ([599203a](https://github.com/getmilpa/agent-workspace/commit/599203a9995e28f1f1892c743dd3760ab88adf96))
* work board drag-drop persists a card's new status to the session (evidence/0484) ([386b102](https://github.com/getmilpa/agent-workspace/commit/386b102e98f9524f1a2e16a6cabb6285a3e9f06f))
* **workspace:** bind every surface by name for a strict Content-Security-Policy ([07c3f7a](https://github.com/getmilpa/agent-workspace/commit/07c3f7abb5e2c651fc9728b6059d31f039ccc48c))
* **workspace:** bind every surface by name for strict Content-Security-Policy ([ff2b818](https://github.com/getmilpa/agent-workspace/commit/ff2b8183ba2f65dee54b57733431ca4f8e044dcd))
* **workspace:** carry prior delivery criteria through the panel ([#89](https://github.com/getmilpa/agent-workspace/issues/89)) ([4423855](https://github.com/getmilpa/agent-workspace/commit/44238558a9217662f4e443ec95b8f44408fd1a59))
* **workspace:** the room declares what its operator needs (greenhouse 0498) ([#98](https://github.com/getmilpa/agent-workspace/issues/98)) ([e7a3389](https://github.com/getmilpa/agent-workspace/commit/e7a33893fe265ac75141a51c32018153e41c3acf))


### Bug Fixes

* a turn that ran on a page leaves it saying what a reload would (greenhouse decisions/0609, I4) ([#141](https://github.com/getmilpa/agent-workspace/issues/141)) ([3fa3712](https://github.com/getmilpa/agent-workspace/commit/3fa3712332b7bc6f4ebf69d6d5afefce867d7059))
* **admin:** the panel's screens carry the Desktop runtime, so their controls work ([#50](https://github.com/getmilpa/agent-workspace/issues/50)) ([a7cdff6](https://github.com/getmilpa/agent-workspace/commit/a7cdff6cb4e198b1784fcc741ec64f1a744cbf63))
* an empty state is a container, not a paragraph ([#74](https://github.com/getmilpa/agent-workspace/issues/74)) ([853460e](https://github.com/getmilpa/agent-workspace/commit/853460ee0172f88b19434a518002b4c3c017e242))
* **data:** name the ledger's session when the shell store holds none ([#34](https://github.com/getmilpa/agent-workspace/issues/34)) ([a6749a2](https://github.com/getmilpa/agent-workspace/commit/a6749a214f336cb4e620a5668ae3f37f39a9d1c0))
* **decisions:** the frontier card shows the refused call and what granting opens ([#104](https://github.com/getmilpa/agent-workspace/issues/104)) ([eda84ef](https://github.com/getmilpa/agent-workspace/commit/eda84efc816eb70228cd9f7eb3df79d288cf0b63))
* **deps:** the admin constraint declares a family range, not a one-minor ceiling ([#19](https://github.com/getmilpa/agent-workspace/issues/19)) ([f5d91a7](https://github.com/getmilpa/agent-workspace/commit/f5d91a739376436f5349bdd1ecbc80206ef5fbd0))
* **desktop:** an answer names the question it was shown, and a promotion's digest (greenhouse decisions/0633) ([#154](https://github.com/getmilpa/agent-workspace/issues/154)) ([9be312a](https://github.com/getmilpa/agent-workspace/commit/9be312a36df186e7074a1bf9a7db0eefa0f373ac))
* **electron:** untrack node_modules, which an add -A swept into the repository ([#49](https://github.com/getmilpa/agent-workspace/issues/49)) ([c7ae382](https://github.com/getmilpa/agent-workspace/commit/c7ae382f0666b1afddce5bf7e13643ca9864368f))
* **hub:** a session the terminal named reaches the hub, and a closed stream is renewed ([#116](https://github.com/getmilpa/agent-workspace/issues/116)) ([ec45634](https://github.com/getmilpa/agent-workspace/commit/ec456348c73454ce3644c2d202bf301b09bbef04))
* **hub:** an app with no panel gets a way out, instead of being told something is broken ([#63](https://github.com/getmilpa/agent-workspace/issues/63)) ([0d0f05b](https://github.com/getmilpa/agent-workspace/commit/0d0f05b497fc8783470c955bb4f69fd69209eebd))
* **i18n:** one catalog for both doors, so a screen section has words at all ([#57](https://github.com/getmilpa/agent-workspace/issues/57)) ([0b21aed](https://github.com/getmilpa/agent-workspace/commit/0b21aedad51208fb3189c953fa0dc387e14ef677))
* **live:** the session strip owns the controls it prints, so «New session» works ([#51](https://github.com/getmilpa/agent-workspace/issues/51)) ([bb18b49](https://github.com/getmilpa/agent-workspace/commit/bb18b49ab89caed80c036fad3058ef12d65f804e))
* **manifest:** upgrade capability briefing, contracts, and metadata ([#158](https://github.com/getmilpa/agent-workspace/issues/158)) ([9c9a11e](https://github.com/getmilpa/agent-workspace/commit/9c9a11e0689b8322b610c37d4334fc0360374002))
* no surface of this package resolves the model any more ([#36](https://github.com/getmilpa/agent-workspace/issues/36)) ([1058d02](https://github.com/getmilpa/agent-workspace/commit/1058d02c1e3086f8faaad845f01e8baafc677fdc))
* painting the model makes no request — asking is a separate method ([#38](https://github.com/getmilpa/agent-workspace/issues/38)) ([20d073e](https://github.com/getmilpa/agent-workspace/commit/20d073e3fad880cd81b669ab9735b8643e1e2bca))
* **panel:** a seated resident is not offered a second seat, and a failed run says why in the thread ([#113](https://github.com/getmilpa/agent-workspace/issues/113)) ([c4ad145](https://github.com/getmilpa/agent-workspace/commit/c4ad145a806d49a73686ec5f3e7c48d8e0439b9b))
* **panel:** the panel holds up through a long run ([#107](https://github.com/getmilpa/agent-workspace/issues/107)) ([b13cd7f](https://github.com/getmilpa/agent-workspace/commit/b13cd7fd7486e66f92e1870e0ff7db8b408d9437))
* project terminated turns in the authenticated panel session ([#85](https://github.com/getmilpa/agent-workspace/issues/85)) ([6030899](https://github.com/getmilpa/agent-workspace/commit/6030899800aef06dbbd54d369251c06f80bf04c2))
* seed the release manifest at 0.55.0, the version this package actually has ([#6](https://github.com/getmilpa/agent-workspace/issues/6)) ([63c5d99](https://github.com/getmilpa/agent-workspace/commit/63c5d997e7f22b98dd21fa708d2d7a3a7aef73e7))
* **settings:** «Use this model» saves the model when there is nothing to change to ([#114](https://github.com/getmilpa/agent-workspace/issues/114)) ([2a931c5](https://github.com/getmilpa/agent-workspace/commit/2a931c579f115ddcfa03638c90d49e3b11171de7))
* **settings:** a field is offered when a write can be AUTHORIZED, not when a judge exists ([#70](https://github.com/getmilpa/agent-workspace/issues/70)) ([548dd6f](https://github.com/getmilpa/agent-workspace/commit/548dd6f5fdc205c35ab0edd7e0988ffd5fee5d19))
* **settings:** every control writes where its value is read, or is not offered ([#59](https://github.com/getmilpa/agent-workspace/issues/59)) ([d43614a](https://github.com/getmilpa/agent-workspace/commit/d43614a137a508115e47ed7508bc54afa781cfa9))
* stream the session board and transcript while preserving activity previews ([#160](https://github.com/getmilpa/agent-workspace/issues/160)) ([99c1c48](https://github.com/getmilpa/agent-workspace/commit/99c1c4844c656e7756ce5936b479d2d5331ea51c))
* **tests:** the client suite holds the new doctrine, and three harness gaps hid the browser ([#53](https://github.com/getmilpa/agent-workspace/issues/53)) ([88fe960](https://github.com/getmilpa/agent-workspace/commit/88fe9604b8a2def408b47b036bf330c4bfe70792))
* the admission card has words for a call the house does not confine, and says whose call the column is about ([#132](https://github.com/getmilpa/agent-workspace/issues/132)) ([ef83030](https://github.com/getmilpa/agent-workspace/commit/ef8303079c031c0b8a012479963cf943be98527c))
* the composer field is seamless inside its box — one border, one authority ([#66](https://github.com/getmilpa/agent-workspace/issues/66)) ([6d32ac1](https://github.com/getmilpa/agent-workspace/commit/6d32ac1ad172ec69761f8f8fe39ebaa7ff186a9b))
* the Desktop's settings and session store live at the app root, never at the working directory ([#99](https://github.com/getmilpa/agent-workspace/issues/99)) ([589e13b](https://github.com/getmilpa/agent-workspace/commit/589e13b1d5ac8f6ae0219d92953f5924f6d07fb7))
* the docblocks say what left without spelling a lab machine's name (greenhouse evidence/1144) ([#145](https://github.com/getmilpa/agent-workspace/issues/145)) ([86669c2](https://github.com/getmilpa/agent-workspace/commit/86669c20ad0eeb83dc96c350bb3c65b8a94529aa))
* the enrollment line sent every reader into a 403 on Approve ([#21](https://github.com/getmilpa/agent-workspace/issues/21)) ([98a0dbc](https://github.com/getmilpa/agent-workspace/commit/98a0dbc5cdd2ad7be7de078c09c7a8ba6646ae6c))
* the files name the package they are in ([#24](https://github.com/getmilpa/agent-workspace/issues/24)) ([72bbc8a](https://github.com/getmilpa/agent-workspace/commit/72bbc8adef007f8b4232ae642c581358cee34816))
* the inbox reads the graph's name from the key the engine actually sends ([#97](https://github.com/getmilpa/agent-workspace/issues/97)) ([a7013c2](https://github.com/getmilpa/agent-workspace/commit/a7013c2afaa6e3c5880f9085f2ac0a3bbfe93733))
* the live endpoint receives the principal the gate left on the request ([#104](https://github.com/getmilpa/agent-workspace/issues/104)) ([6b9f394](https://github.com/getmilpa/agent-workspace/commit/6b9f394bcc3876a6144db28ad45ed49de3e52d70))
* the model chip says what the provider answered, and the composer loses a button with no verb ([#72](https://github.com/getmilpa/agent-workspace/issues/72)) ([0c559ab](https://github.com/getmilpa/agent-workspace/commit/0c559abb891175cb9ecedd7bea53946e5f0ab8dc))
* the panel answers yes/no; a card still carrying sí still resumes ([#109](https://github.com/getmilpa/agent-workspace/issues/109)) ([33da3b6](https://github.com/getmilpa/agent-workspace/commit/33da3b6312c2fca010dbb1a27650b32ada2fdc23))
* the panel reads the house's «no» whether it arrives as a 2xx or as a 409 ([#125](https://github.com/getmilpa/agent-workspace/issues/125)) ([fe2afef](https://github.com/getmilpa/agent-workspace/commit/fe2afef0e27bb1defba6af912464b85135a8cc63))
* the panel stops posting who answers a graph decision ([#111](https://github.com/getmilpa/agent-workspace/issues/111)) ([99b144a](https://github.com/getmilpa/agent-workspace/commit/99b144a5ad5dbe5126ca858b08b0188aa2edfb6c))
* the plugin declares #[PluginMetadata] so the runtime can boot it ([b5361d5](https://github.com/getmilpa/agent-workspace/commit/b5361d53346b6ef13240adfebd4b11d116718755))
* the suggest still spoke the old name, and said the relationship backwards ([#3](https://github.com/getmilpa/agent-workspace/issues/3)) ([ebdcabb](https://github.com/getmilpa/agent-workspace/commit/ebdcabbfc792b650fe665b8de4a97725853e2c36))
* the token counter shows a labeled estimate, not a frozen zero ([#62](https://github.com/getmilpa/agent-workspace/issues/62)) ([faa54e7](https://github.com/getmilpa/agent-workspace/commit/faa54e7aa0bd46cf828660565d73287a3b5d690e))
* the workspace's signing secret fails closed, like the live wire ([#122](https://github.com/getmilpa/agent-workspace/issues/122)) ([88e80df](https://github.com/getmilpa/agent-workspace/commit/88e80df2ffc4690fb91176ef729159b73d997bfb))
* this package's gates do not depend on which runtime they have installed ([#137](https://github.com/getmilpa/agent-workspace/issues/137)) ([d0e77cb](https://github.com/getmilpa/agent-workspace/commit/d0e77cb90b2526b9db54d577ed517aa5d1c0b810))
* **web:** write the key of a tab as text and serve files as their type ([afad505](https://github.com/getmilpa/agent-workspace/commit/afad505f4aa264b79be299498ac2664ddb77347b))
* **workspace:** share one validated ledger projection across the desktop ([#165](https://github.com/getmilpa/agent-workspace/issues/165)) ([c4ac13d](https://github.com/getmilpa/agent-workspace/commit/c4ac13d7061cac76d8b13780b999e43a793f1ee1))
* **workspace:** the commands it prints can be typed, and three tests that could not tell ([#79](https://github.com/getmilpa/agent-workspace/issues/79)) ([8b895c7](https://github.com/getmilpa/agent-workspace/commit/8b895c7ca2ee3b615e44289bfca3c4d7b8af6711))


### Performance Improvements

* **ci:** batch PHP lint, run static checks in parallel, and clear dangling JS test timers ([#169](https://github.com/getmilpa/agent-workspace/issues/169)) ([f809d35](https://github.com/getmilpa/agent-workspace/commit/f809d35176478e68f6968ca69a1fad8a6a28dcc2))


### Miscellaneous Chores

* release milpa/desktop-app as 0.1.0 ([12a3598](https://github.com/getmilpa/agent-workspace/commit/12a35986847c5a2bebc08595fe81ad97723df63d))

## [0.98.0](https://github.com/getmilpa/agent-workspace/compare/v0.97.1...v0.98.0) (2026-12-27)


### Features

* **workspace:** bind every surface by name for a strict Content-Security-Policy ([07c3f7a](https://github.com/getmilpa/agent-workspace/commit/07c3f7abb5e2c651fc9728b6059d31f039ccc48c))
* **workspace:** bind every surface by name for strict Content-Security-Policy ([ff2b818](https://github.com/getmilpa/agent-workspace/commit/ff2b8183ba2f65dee54b57733431ca4f8e044dcd))


### Bug Fixes

* **web:** write the key of a tab as text and serve files as their type ([afad505](https://github.com/getmilpa/agent-workspace/commit/afad505f4aa264b79be299498ac2664ddb77347b))


### Performance Improvements

* **ci:** batch PHP lint, run static checks in parallel, and clear dangling JS test timers ([#169](https://github.com/getmilpa/agent-workspace/issues/169)) ([f809d35](https://github.com/getmilpa/agent-workspace/commit/f809d35176478e68f6968ca69a1fad8a6a28dcc2))

## [0.97.1](https://github.com/getmilpa/agent-workspace/compare/v0.97.0...v0.97.1) (2026-12-22)


### Bug Fixes

* **workspace:** share one validated ledger projection across the desktop ([#165](https://github.com/getmilpa/agent-workspace/issues/165)) ([c4ac13d](https://github.com/getmilpa/agent-workspace/commit/c4ac13d7061cac76d8b13780b999e43a793f1ee1))

## [0.97.0](https://github.com/getmilpa/agent-workspace/compare/v0.96.2...v0.97.0) (2026-12-19)

### Features

* Read original and versioned session records together under a shared lock. Restore each model call before building its activity preview or transcript.
* Skip damaged versioned rows and rows that require an unavailable decoder. A valid short or Unicode preview retains its text.
* When installed, `milpa/event-store` must be at least 0.6.

## [0.96.2](https://github.com/getmilpa/agent-workspace/compare/v0.96.1...v0.96.2) (2026-12-19)


### Bug Fixes

* Stream the session board and transcript while preserving full activity previews for model calls.
* Reject incomplete checks or active workflows when the release guard times out.

## [0.96.1](https://github.com/getmilpa/agent-workspace/compare/v0.96.0...v0.96.1) (2026-12-16)


### Bug Fixes

* **manifest:** upgrade capability briefing, contracts, and metadata ([#158](https://github.com/getmilpa/agent-workspace/issues/158)) ([9c9a11e](https://github.com/getmilpa/agent-workspace/commit/9c9a11e0689b8322b610c37d4334fc0360374002))

## [0.96.0](https://github.com/getmilpa/agent-workspace/compare/v0.95.0...v0.96.0) (2026-11-14)


### Features

* **desktop:** a person sees what a promotion lands before answering it (greenhouse decisions/0628) ([#152](https://github.com/getmilpa/agent-workspace/issues/152)) ([960c05b](https://github.com/getmilpa/agent-workspace/commit/960c05b40755b0316cbef74cd82add24d3670612))


### Bug Fixes

* **desktop:** an answer names the question it was shown, and a promotion's digest (greenhouse decisions/0633) ([#154](https://github.com/getmilpa/agent-workspace/issues/154)) ([9be312a](https://github.com/getmilpa/agent-workspace/commit/9be312a36df186e7074a1bf9a7db0eefa0f373ac))

## [0.95.0](https://github.com/getmilpa/agent-workspace/compare/v0.94.0...v0.95.0) (2026-10-11)


### Features

* the composer says why it cannot drive the agent — the scope it lacks and how to get it (greenhouse decisions/0609) ([#147](https://github.com/getmilpa/agent-workspace/issues/147)) ([e677ed4](https://github.com/getmilpa/agent-workspace/commit/e677ed42f85f66e7a05ed1b09f7b41ae91cc6a55))


### Bug Fixes

* the docblocks say what left without spelling a lab machine's name (greenhouse evidence/1144) ([#145](https://github.com/getmilpa/agent-workspace/issues/145)) ([86669c2](https://github.com/getmilpa/agent-workspace/commit/86669c20ad0eeb83dc96c350bb3c65b8a94529aa))

## [0.94.0](https://github.com/getmilpa/agent-workspace/compare/v0.93.1...v0.94.0) (2026-10-09)


### Features

* what a session rehearsed and did not apply is said beside the verdict (greenhouse decisions/0605) ([#143](https://github.com/getmilpa/agent-workspace/issues/143)) ([218e488](https://github.com/getmilpa/agent-workspace/commit/218e488a747def9bdc2d7d7690660ca386076f68))

## [0.93.1](https://github.com/getmilpa/agent-workspace/compare/v0.93.0...v0.93.1) (2026-10-09)


### Bug Fixes

* a turn that ran on a page leaves it saying what a reload would (greenhouse decisions/0609, I4) ([#141](https://github.com/getmilpa/agent-workspace/issues/141)) ([3fa3712](https://github.com/getmilpa/agent-workspace/commit/3fa3712332b7bc6f4ebf69d6d5afefce867d7059))

## [0.93.0](https://github.com/getmilpa/agent-workspace/compare/v0.92.0...v0.93.0) (2026-10-09)


### Features

* a person's own conversation is told what it cannot do — dimmed, with its why (greenhouse decisions/0609) ([#139](https://github.com/getmilpa/agent-workspace/issues/139)) ([8851851](https://github.com/getmilpa/agent-workspace/commit/8851851bd44ce55deedf2e5946477b36e0251d80))

## [0.92.0](https://github.com/getmilpa/agent-workspace/compare/v0.91.1...v0.92.0) (2026-10-08)


### Features

* the cards say when a capability is in works, whose permit admitting closes, what a grant suspends and how far it reaches (greenhouse decisions/0590, 0602) ([#136](https://github.com/getmilpa/agent-workspace/issues/136)) ([b7cdc21](https://github.com/getmilpa/agent-workspace/commit/b7cdc210ae43986a2bc1724a931d21d7f3994468))


### Bug Fixes

* this package's gates do not depend on which runtime they have installed ([#137](https://github.com/getmilpa/agent-workspace/issues/137)) ([d0e77cb](https://github.com/getmilpa/agent-workspace/commit/d0e77cb90b2526b9db54d577ed517aa5d1c0b810))

## [0.91.1](https://github.com/getmilpa/agent-workspace/compare/v0.91.0...v0.91.1) (2026-10-07)


### Bug Fixes

* the admission card has words for a call the house does not confine, and says whose call the column is about ([#132](https://github.com/getmilpa/agent-workspace/issues/132)) ([ef83030](https://github.com/getmilpa/agent-workspace/commit/ef8303079c031c0b8a012479963cf943be98527c))

## [0.91.0](https://github.com/getmilpa/agent-workspace/compare/v0.90.0...v0.91.0) (2026-10-07)


### Features

* a person takes one admission back from the panel (greenhouse decisions/0590) ([#130](https://github.com/getmilpa/agent-workspace/issues/130)) ([fb7e486](https://github.com/getmilpa/agent-workspace/commit/fb7e486a5442a4bb1ef5069da9498f54d2554e8b))

## [0.90.0](https://github.com/getmilpa/agent-workspace/compare/v0.89.0...v0.90.0) (2026-10-07)


### Features

* a person admits a built verb from the panel, seeing its contract (greenhouse decisions/0590, 0597) ([#128](https://github.com/getmilpa/agent-workspace/issues/128)) ([5d209b2](https://github.com/getmilpa/agent-workspace/commit/5d209b22d66e960daad4befb112bd11506aa9ac9))

## [0.89.0](https://github.com/getmilpa/agent-workspace/compare/v0.88.1...v0.89.0) (2026-10-07)


### Features

* a graph's card says, to whoever is looking, which options they may take ([#126](https://github.com/getmilpa/agent-workspace/issues/126)) ([3f420bd](https://github.com/getmilpa/agent-workspace/commit/3f420bdcca1bf682510b8cba3268465829656f2a))


### Bug Fixes

* the panel reads the house's «no» whether it arrives as a 2xx or as a 409 ([#125](https://github.com/getmilpa/agent-workspace/issues/125)) ([fe2afef](https://github.com/getmilpa/agent-workspace/commit/fe2afef0e27bb1defba6af912464b85135a8cc63))

## [0.88.1](https://github.com/getmilpa/agent-workspace/compare/v0.88.0...v0.88.1) (2026-10-05)


### Bug Fixes

* the workspace's signing secret fails closed, like the live wire ([#122](https://github.com/getmilpa/agent-workspace/issues/122)) ([88e80df](https://github.com/getmilpa/agent-workspace/commit/88e80df2ffc4690fb91176ef729159b73d997bfb))

## [0.88.0](https://github.com/getmilpa/agent-workspace/compare/v0.87.0...v0.88.0) (2026-10-03)


### Features

* what the house decides reaches the panel by push, and by a poll when there is no hub (greenhouse decisions/0563) ([#120](https://github.com/getmilpa/agent-workspace/issues/120)) ([928ea16](https://github.com/getmilpa/agent-workspace/commit/928ea1613a69e3015de7d7377963bd7e0d4c6901))

## [0.87.0](https://github.com/getmilpa/agent-workspace/compare/v0.86.2...v0.87.0) (2026-10-03)


### Features

* a command the workspace prints carries the way to reach the house (greenhouse decisions/0560) ([#118](https://github.com/getmilpa/agent-workspace/issues/118)) ([d9896f3](https://github.com/getmilpa/agent-workspace/commit/d9896f3794df1ce08afb10e1b18e4749339dd287))

## [0.86.2](https://github.com/getmilpa/agent-workspace/compare/v0.86.1...v0.86.2) (2026-10-03)


### Bug Fixes

* **hub:** a session the terminal named reaches the hub, and a closed stream is renewed ([#116](https://github.com/getmilpa/agent-workspace/issues/116)) ([ec45634](https://github.com/getmilpa/agent-workspace/commit/ec456348c73454ce3644c2d202bf301b09bbef04))

## [0.86.1](https://github.com/getmilpa/agent-workspace/compare/v0.86.0...v0.86.1) (2026-09-30)


### Bug Fixes

* **panel:** a seated resident is not offered a second seat, and a failed run says why in the thread ([#113](https://github.com/getmilpa/agent-workspace/issues/113)) ([c4ad145](https://github.com/getmilpa/agent-workspace/commit/c4ad145a806d49a73686ec5f3e7c48d8e0439b9b))
* **settings:** «Use this model» saves the model when there is nothing to change to ([#114](https://github.com/getmilpa/agent-workspace/issues/114)) ([2a931c5](https://github.com/getmilpa/agent-workspace/commit/2a931c579f115ddcfa03638c90d49e3b11171de7))

## [0.86.0](https://github.com/getmilpa/agent-workspace/compare/v0.85.2...v0.86.0) (2026-09-29)


### ⚠ BREAKING CHANGES

* DecisionsInboxView::html() no longer takes $principal, and this package conflicts with milpa/orchestrator < 0.12, whose graph:decide still requires the principal the panel no longer sends.

### Bug Fixes

* the panel stops posting who answers a graph decision ([#111](https://github.com/getmilpa/agent-workspace/issues/111)) ([99b144a](https://github.com/getmilpa/agent-workspace/commit/99b144a5ad5dbe5126ca858b08b0188aa2edfb6c))

## [0.85.2](https://github.com/getmilpa/agent-workspace/compare/v0.85.1...v0.85.2) (2026-09-29)


### Bug Fixes

* the panel answers yes/no; a card still carrying sí still resumes ([#109](https://github.com/getmilpa/agent-workspace/issues/109)) ([33da3b6](https://github.com/getmilpa/agent-workspace/commit/33da3b6312c2fca010dbb1a27650b32ada2fdc23))

## [0.85.1](https://github.com/getmilpa/agent-workspace/compare/v0.85.0...v0.85.1) (2026-09-29)


### Bug Fixes

* **panel:** the panel holds up through a long run ([#107](https://github.com/getmilpa/agent-workspace/issues/107)) ([b13cd7f](https://github.com/getmilpa/agent-workspace/commit/b13cd7fd7486e66f92e1870e0ff7db8b408d9437))

## [0.85.0](https://github.com/getmilpa/agent-workspace/compare/v0.84.0...v0.85.0) (2026-09-29)


### Features

* **panel:** the house's closure verdict is shown where the work is read ([#105](https://github.com/getmilpa/agent-workspace/issues/105)) ([6ad621a](https://github.com/getmilpa/agent-workspace/commit/6ad621adc5186180aaac204581ff185e4337720d))


### Bug Fixes

* **decisions:** the frontier card shows the refused call and what granting opens ([#104](https://github.com/getmilpa/agent-workspace/issues/104)) ([eda84ef](https://github.com/getmilpa/agent-workspace/commit/eda84efc816eb70228cd9f7eb3df79d288cf0b63))

## [0.84.0](https://github.com/getmilpa/agent-workspace/compare/v0.83.0...v0.84.0) (2026-09-28)


### Features

* **stack:** the Mercure hub names its signature, and an embedded hub declares no container ([#102](https://github.com/getmilpa/agent-workspace/issues/102)) ([724cd36](https://github.com/getmilpa/agent-workspace/commit/724cd363fff96b5e317529264120026a5e43c25e))

## [0.83.0](https://github.com/getmilpa/agent-workspace/compare/v0.82.0...v0.83.0) (2026-09-28)


### Features

* **panel:** give the resident a seat from the inbox, and show the seats you answer for (greenhouse 0499) ([#100](https://github.com/getmilpa/agent-workspace/issues/100)) ([f6160a5](https://github.com/getmilpa/agent-workspace/commit/f6160a540b2fe73c9066fe812208ab2659ab1f2e))

## [0.82.0](https://github.com/getmilpa/agent-workspace/compare/v0.81.0...v0.82.0) (2026-09-28)


### Features

* **panel:** mount the composer's and Settings' own doors (greenhouse 0497) ([#97](https://github.com/getmilpa/agent-workspace/issues/97)) ([4f9ccf0](https://github.com/getmilpa/agent-workspace/commit/4f9ccf024d4b00498532f733906f11ff364c4aed))
* **workspace:** the room declares what its operator needs (greenhouse 0498) ([#98](https://github.com/getmilpa/agent-workspace/issues/98)) ([e7a3389](https://github.com/getmilpa/agent-workspace/commit/e7a33893fe265ac75141a51c32018153e41c3acf))

## [0.81.0](https://github.com/getmilpa/agent-workspace/compare/v0.80.0...v0.81.0) (2026-09-28)


### Features

* **panel:** mount the inbox's own doors to answer, run and decide (greenhouse 0495) ([#95](https://github.com/getmilpa/agent-workspace/issues/95)) ([2771ec7](https://github.com/getmilpa/agent-workspace/commit/2771ec7fd1d47632e42bfc33b4e2f3dc3d6d3d54))

## [0.80.0](https://github.com/getmilpa/agent-workspace/compare/v0.79.0...v0.80.0) (2026-09-28)


### Features

* **panel:** show the seats you enrolled and grant what they were refused ([#93](https://github.com/getmilpa/agent-workspace/issues/93)) ([205a385](https://github.com/getmilpa/agent-workspace/commit/205a385f6c913011283c5ab17300a4986bc1e33b))

## [0.79.0](https://github.com/getmilpa/agent-workspace/compare/v0.78.0...v0.79.0) (2026-09-16)


### Features

* open server-recognized panel tasks (greenhouse 0406/0724) ([#91](https://github.com/getmilpa/agent-workspace/issues/91)) ([73f76b7](https://github.com/getmilpa/agent-workspace/commit/73f76b7a7c3edc546e86591e459f5a63c765476f))

## [0.78.0](https://github.com/getmilpa/agent-workspace/compare/v0.77.0...v0.78.0) (2026-09-16)


### Features

* **workspace:** carry prior delivery criteria through the panel ([#89](https://github.com/getmilpa/agent-workspace/issues/89)) ([4423855](https://github.com/getmilpa/agent-workspace/commit/44238558a9217662f4e443ec95b8f44408fd1a59))

## [0.77.0](https://github.com/getmilpa/agent-workspace/compare/v0.76.1...v0.77.0) (2026-09-15)


### Features

* show native delivery evidence in the agent workspace ([#87](https://github.com/getmilpa/agent-workspace/issues/87)) ([295c65a](https://github.com/getmilpa/agent-workspace/commit/295c65aaa05b412a31e016b6466e62b74ad1a38f))

## [0.76.1](https://github.com/getmilpa/agent-workspace/compare/v0.76.0...v0.76.1) (2026-09-15)


### Bug Fixes

* project terminated turns in the authenticated panel session ([#85](https://github.com/getmilpa/agent-workspace/issues/85)) ([6030899](https://github.com/getmilpa/agent-workspace/commit/6030899800aef06dbbd54d369251c06f80bf04c2))

## [0.76.0](https://github.com/getmilpa/agent-workspace/compare/v0.75.0...v0.76.0) (2026-09-14)


### ⚠ BREAKING CHANGES

* **plugin:** AgentWorkspacePlugin::COMPONENTS is gone (use declaredComponents(), Surfaces::components() or DeepScreens::components()); the surfaces and DesktopStore are no longer registered in the container; routes() needs milpa/http >= 0.5.

### Features

* **plugin:** keep only the registrations somebody reads, declare routes by verb, one list for the components ([3cfb8e8](https://github.com/getmilpa/agent-workspace/commit/3cfb8e89c0d86118a81d50cc608876bd9105254b))

## [0.75.0](https://github.com/getmilpa/agent-workspace/compare/v0.74.1...v0.75.0) (2026-09-12)


### Features

* **preview:** open host screen draft review from the panel ([f4e9749](https://github.com/getmilpa/agent-workspace/commit/f4e97490618380e39fbbf876b7ca80ee0d7c1ba7))
* **preview:** open host screen draft review from the panel ([8465542](https://github.com/getmilpa/agent-workspace/commit/84655423abd516d9d1ba0f3edcb637a313fc486f))

## [0.74.1](https://github.com/getmilpa/agent-workspace/compare/v0.74.0...v0.74.1) (2026-09-11)


### Bug Fixes

* **workspace:** the commands it prints can be typed, and three tests that could not tell ([#79](https://github.com/getmilpa/agent-workspace/issues/79)) ([8b895c7](https://github.com/getmilpa/agent-workspace/commit/8b895c7ca2ee3b615e44289bfca3c4d7b8af6711))

## [0.74.0](https://github.com/getmilpa/agent-workspace/compare/v0.73.3...v0.74.0) (2026-09-10)


### Features

* the tab named Context shows the context ([#76](https://github.com/getmilpa/agent-workspace/issues/76)) ([fc96489](https://github.com/getmilpa/agent-workspace/commit/fc96489bd7510b9be1051aca52e7853f919e589d))

## [0.73.3](https://github.com/getmilpa/agent-workspace/compare/v0.73.2...v0.73.3) (2026-09-10)


### Bug Fixes

* an empty state is a container, not a paragraph ([#74](https://github.com/getmilpa/agent-workspace/issues/74)) ([853460e](https://github.com/getmilpa/agent-workspace/commit/853460ee0172f88b19434a518002b4c3c017e242))

## [0.73.2](https://github.com/getmilpa/agent-workspace/compare/v0.73.1...v0.73.2) (2026-09-10)


### Bug Fixes

* the model chip says what the provider answered, and the composer loses a button with no verb ([#72](https://github.com/getmilpa/agent-workspace/issues/72)) ([0c559ab](https://github.com/getmilpa/agent-workspace/commit/0c559abb891175cb9ecedd7bea53946e5f0ab8dc))

## [0.73.1](https://github.com/getmilpa/agent-workspace/compare/v0.73.0...v0.73.1) (2026-09-10)


### Bug Fixes

* **settings:** a field is offered when a write can be AUTHORIZED, not when a judge exists ([#70](https://github.com/getmilpa/agent-workspace/issues/70)) ([548dd6f](https://github.com/getmilpa/agent-workspace/commit/548dd6f5fdc205c35ab0edd7e0988ffd5fee5d19))

## [0.73.0](https://github.com/getmilpa/agent-workspace/compare/v0.72.0...v0.73.0) (2026-09-10)


### ⚠ BREAKING CHANGES

* the config namespace is `workspace` (was `desktop`) and the routes are `/workspace/*`. An app declaring the old namespace refuses to boot and is told the one-line fix.

### Features

* the package stops calling itself «desktop» where a person reads it ([#68](https://github.com/getmilpa/agent-workspace/issues/68)) ([32f4533](https://github.com/getmilpa/agent-workspace/commit/32f45336b53ba05b76c29afc2ed269d90ffb31b8))

## [0.72.0](https://github.com/getmilpa/agent-workspace/compare/v0.71.1...v0.72.0) (2026-09-10)


### ⚠ BREAKING CHANGES

* `GET /desktop` and nine sibling routes are gone; `milpa/admin` is now a `require`. An app that linked to the page links to the panel's Agent section instead.

### Features

* the /desktop page is retired — the panel is the workspace ([#65](https://github.com/getmilpa/agent-workspace/issues/65)) ([8c4b80a](https://github.com/getmilpa/agent-workspace/commit/8c4b80a40a34d97f653f3f0dbd18cad9054d6942))

## [0.71.1](https://github.com/getmilpa/agent-workspace/compare/v0.71.0...v0.71.1) (2026-09-10)


### Bug Fixes

* **hub:** an app with no panel gets a way out, instead of being told something is broken ([#63](https://github.com/getmilpa/agent-workspace/issues/63)) ([0d0f05b](https://github.com/getmilpa/agent-workspace/commit/0d0f05b497fc8783470c955bb4f69fd69209eebd))

## [0.71.0](https://github.com/getmilpa/agent-workspace/compare/v0.70.2...v0.71.0) (2026-09-10)


### Features

* **model:** the model list comes from the endpoint, and the composer has a chip that switches it ([#61](https://github.com/getmilpa/agent-workspace/issues/61)) ([efa80e4](https://github.com/getmilpa/agent-workspace/commit/efa80e4dc14ef7da4471cdb75a7b6f1f968c61a1))

## [0.70.2](https://github.com/getmilpa/agent-workspace/compare/v0.70.1...v0.70.2) (2026-09-10)


### Bug Fixes

* **settings:** every control writes where its value is read, or is not offered ([#59](https://github.com/getmilpa/agent-workspace/issues/59)) ([d43614a](https://github.com/getmilpa/agent-workspace/commit/d43614a137a508115e47ed7508bc54afa781cfa9))

## [0.70.1](https://github.com/getmilpa/agent-workspace/compare/v0.70.0...v0.70.1) (2026-09-10)


### Bug Fixes

* **i18n:** one catalog for both doors, so a screen section has words at all ([#57](https://github.com/getmilpa/agent-workspace/issues/57)) ([0b21aed](https://github.com/getmilpa/agent-workspace/commit/0b21aedad51208fb3189c953fa0dc387e14ef677))

## [0.70.0](https://github.com/getmilpa/agent-workspace/compare/v0.69.1...v0.70.0) (2026-09-10)


### Features

* **settings:** the screen accepts a provider key, in the shape Rod chose ([#55](https://github.com/getmilpa/agent-workspace/issues/55)) ([7aaa3ba](https://github.com/getmilpa/agent-workspace/commit/7aaa3ba120790854a1002ff89ddcca82dfbf2f20))

## [0.69.1](https://github.com/getmilpa/agent-workspace/compare/v0.69.0...v0.69.1) (2026-09-10)


### Bug Fixes

* **live:** the session strip owns the controls it prints, so «New session» works ([#51](https://github.com/getmilpa/agent-workspace/issues/51)) ([bb18b49](https://github.com/getmilpa/agent-workspace/commit/bb18b49ab89caed80c036fad3058ef12d65f804e))
* **tests:** the client suite holds the new doctrine, and three harness gaps hid the browser ([#53](https://github.com/getmilpa/agent-workspace/issues/53)) ([88fe960](https://github.com/getmilpa/agent-workspace/commit/88fe9604b8a2def408b47b036bf330c4bfe70792))

## [0.69.0](https://github.com/getmilpa/agent-workspace/compare/v0.68.0...v0.69.0) (2026-09-10)


### Features

* **electron:** the native window opens the panel, not a second shell ([#47](https://github.com/getmilpa/agent-workspace/issues/47)) ([a5c3f78](https://github.com/getmilpa/agent-workspace/commit/a5c3f78776225a785160fe8a9f9f9768701b9870))


### Bug Fixes

* **admin:** the panel's screens carry the Desktop runtime, so their controls work ([#50](https://github.com/getmilpa/agent-workspace/issues/50)) ([a7cdff6](https://github.com/getmilpa/agent-workspace/commit/a7cdff6cb4e198b1784fcc741ec64f1a744cbf63))
* **electron:** untrack node_modules, which an add -A swept into the repository ([#49](https://github.com/getmilpa/agent-workspace/issues/49)) ([c7ae382](https://github.com/getmilpa/agent-workspace/commit/c7ae382f0666b1afddce5bf7e13643ca9864368f))

## [0.68.0](https://github.com/getmilpa/agent-workspace/compare/v0.67.0...v0.68.0) (2026-09-10)


### Features

* **admin:** the Agent section says which session it is, and the status bar stops lying ([#45](https://github.com/getmilpa/agent-workspace/issues/45)) ([477851c](https://github.com/getmilpa/agent-workspace/commit/477851cdab574d78c73da2f097bbdb51320c76ca))

## [0.67.0](https://github.com/getmilpa/agent-workspace/compare/v0.66.3...v0.67.0) (2026-09-10)


### Features

* **admin:** the deep screens are sections under Agent, behind its gear ([#41](https://github.com/getmilpa/agent-workspace/issues/41)) ([d441942](https://github.com/getmilpa/agent-workspace/commit/d4419424c63a3164b7de0378027df6e994133096))

## [0.66.3](https://github.com/getmilpa/agent-workspace/compare/v0.66.2...v0.66.3) (2026-09-10)


### Bug Fixes

* painting the model makes no request — asking is a separate method ([#38](https://github.com/getmilpa/agent-workspace/issues/38)) ([20d073e](https://github.com/getmilpa/agent-workspace/commit/20d073e3fad880cd81b669ab9735b8643e1e2bca))

## [0.66.2](https://github.com/getmilpa/agent-workspace/compare/v0.66.1...v0.66.2) (2026-09-10)


### Bug Fixes

* no surface of this package resolves the model any more ([#36](https://github.com/getmilpa/agent-workspace/issues/36)) ([1058d02](https://github.com/getmilpa/agent-workspace/commit/1058d02c1e3086f8faaad845f01e8baafc677fdc))

## [0.66.1](https://github.com/getmilpa/agent-workspace/compare/v0.66.0...v0.66.1) (2026-09-09)


### Bug Fixes

* **data:** name the ledger's session when the shell store holds none ([#34](https://github.com/getmilpa/agent-workspace/issues/34)) ([a6749a2](https://github.com/getmilpa/agent-workspace/commit/a6749a214f336cb4e620a5668ae3f37f39a9d1c0))

## [0.66.0](https://github.com/getmilpa/agent-workspace/compare/v0.65.0...v0.66.0) (2026-09-09)


### Features

* **conversation:** the session is inhabited from anywhere, and its request is painted ([#32](https://github.com/getmilpa/agent-workspace/issues/32)) ([38ec3c5](https://github.com/getmilpa/agent-workspace/commit/38ec3c5abedd7727df303ea756c7b2cd6ddf81c6))

## [0.65.0](https://github.com/getmilpa/agent-workspace/compare/v0.64.0...v0.65.0) (2026-09-09)


### Features

* **conversation:** the turn is the unit of the thread ([#30](https://github.com/getmilpa/agent-workspace/issues/30)) ([3ecfa86](https://github.com/getmilpa/agent-workspace/commit/3ecfa866f96fe008941db2f107272f8f5ba0411c))

## [0.64.0](https://github.com/getmilpa/agent-workspace/compare/v0.63.0...v0.64.0) (2026-09-09)


### Features

* a surface that cannot write headers can still open the live feed ([#28](https://github.com/getmilpa/agent-workspace/issues/28)) ([33b2d05](https://github.com/getmilpa/agent-workspace/commit/33b2d0553dd6783f20cb27c849004aaa6a93d81a))

## [0.63.0](https://github.com/getmilpa/agent-workspace/compare/v0.62.1...v0.63.0) (2026-09-09)


### Features

* the room says when it is running degraded ([#26](https://github.com/getmilpa/agent-workspace/issues/26)) ([8a95b47](https://github.com/getmilpa/agent-workspace/commit/8a95b47f107133943f2adfe6f4796c3b41543141))

## [0.62.1](https://github.com/getmilpa/agent-workspace/compare/v0.62.0...v0.62.1) (2026-09-09)


### Bug Fixes

* the files name the package they are in ([#24](https://github.com/getmilpa/agent-workspace/issues/24)) ([72bbc8a](https://github.com/getmilpa/agent-workspace/commit/72bbc8adef007f8b4232ae642c581358cee34816))

## [0.62.0](https://github.com/getmilpa/agent-workspace/compare/v0.61.1...v0.62.0) (2026-09-09)


### Features

* declare the plugin in the manifest, so enabling the capability wires it ([#23](https://github.com/getmilpa/agent-workspace/issues/23)) ([feebdd9](https://github.com/getmilpa/agent-workspace/commit/feebdd9a37f17c875a95793befbd97b9f334cfa1))


### Bug Fixes

* the enrollment line sent every reader into a 403 on Approve ([#21](https://github.com/getmilpa/agent-workspace/issues/21)) ([98a0dbc](https://github.com/getmilpa/agent-workspace/commit/98a0dbc5cdd2ad7be7de078c09c7a8ba6646ae6c))

## [0.61.1](https://github.com/getmilpa/agent-workspace/compare/v0.61.0...v0.61.1) (2026-09-08)


### Bug Fixes

* **deps:** the admin constraint declares a family range, not a one-minor ceiling ([#19](https://github.com/getmilpa/agent-workspace/issues/19)) ([f5d91a7](https://github.com/getmilpa/agent-workspace/commit/f5d91a739376436f5349bdd1ecbc80206ef5fbd0))

## [0.61.0](https://github.com/getmilpa/agent-workspace/compare/v0.60.0...v0.61.0) (2026-09-08)


### Features

* **composer:** declare the type that makes the capability discoverable ([#17](https://github.com/getmilpa/agent-workspace/issues/17)) ([54876d1](https://github.com/getmilpa/agent-workspace/commit/54876d183c63a1687d09019390423660d72f4ce2))

## [0.60.0](https://github.com/getmilpa/agent-workspace/compare/v0.59.0...v0.60.0) (2026-09-08)


### Features

* **events:** the manifest names the holder, so a process that builds nothing still knows the events ([#15](https://github.com/getmilpa/agent-workspace/issues/15)) ([40a66d1](https://github.com/getmilpa/agent-workspace/commit/40a66d129deead85225d0275a2c366afd8dcfe14))

## [0.59.0](https://github.com/getmilpa/agent-workspace/compare/v0.58.0...v0.59.0) (2026-09-08)


### Features

* **events:** the workspace declares every event it dispatches ([#13](https://github.com/getmilpa/agent-workspace/issues/13)) ([432d735](https://github.com/getmilpa/agent-workspace/commit/432d7359eee68a32d1a2c858e0afb9e318582ae6))

## [0.58.0](https://github.com/getmilpa/agent-workspace/compare/v0.57.0...v0.58.0) (2026-09-08)


### Features

* **session:** every surface reads the named session from the ledger ([#11](https://github.com/getmilpa/agent-workspace/issues/11)) ([8528efe](https://github.com/getmilpa/agent-workspace/commit/8528efebe3854b56c9a4217909d213e67d960e61))

## [0.57.0](https://github.com/getmilpa/agent-workspace/compare/v0.56.0...v0.57.0) (2026-09-08)


### Features

* **session:** the session lives in the URL and the thread is replayed from the ledger ([#9](https://github.com/getmilpa/agent-workspace/issues/9)) ([1f803a7](https://github.com/getmilpa/agent-workspace/commit/1f803a7154165c2e552c3307fb45145246be858f))

## [0.56.0](https://github.com/getmilpa/agent-workspace/compare/v0.55.1...v0.56.0) (2026-09-08)


### Features

* **decisions:** run a declared sequence from the inbox, and answer its pause in place ([#7](https://github.com/getmilpa/agent-workspace/issues/7)) ([9a4e1e6](https://github.com/getmilpa/agent-workspace/commit/9a4e1e61046c1f58e3fa9ccf28b9fb52b82cb034))

## [0.55.1](https://github.com/getmilpa/agent-workspace/compare/v0.55.0...v0.55.1) (2026-09-07)


### Bug Fixes

* seed the release manifest at 0.55.0, the version this package actually has ([#6](https://github.com/getmilpa/agent-workspace/issues/6)) ([63c5d99](https://github.com/getmilpa/agent-workspace/commit/63c5d997e7f22b98dd21fa708d2d7a3a7aef73e7))
* the suggest still spoke the old name, and said the relationship backwards ([#3](https://github.com/getmilpa/agent-workspace/issues/3)) ([ebdcabb](https://github.com/getmilpa/agent-workspace/commit/ebdcabbfc792b650fe665b8de4a97725853e2c36))

## [0.1.0](https://github.com/getmilpa/agent-workspace/compare/v0.54.0...v0.1.0) (2026-09-07)


### ⚠ BREAKING CHANGES

* the package is milpa/agent-workspace, every Milpa\DesktopApp\ class is Milpa\AgentWorkspace\, DesktopAppPlugin is AgentWorkspacePlugin, the plugin's registered name is AgentWorkspace, and the capability id is agent-workspace providing [agent-workspace]. See UPGRADING.md.

### Features

* a live event feed — plugins push shell changes to the browser over SSE ([dd5aba3](https://github.com/getmilpa/agent-workspace/commit/dd5aba320beda47d5e7eb9d1276bb04a338e37b5))
* a Skills surface — the skills the agent carries, and who may invoke each ([#77](https://github.com/getmilpa/agent-workspace/issues/77)) ([dc9784d](https://github.com/getmilpa/agent-workspace/commit/dc9784da6544f129dcd4897432c8d924da632e79))
* all wireframe screens on real data — Auth, Work board, Audit, sessions, counters (evidence/0482) ([c1e8519](https://github.com/getmilpa/agent-workspace/commit/c1e85190fb2159c25127d5d5c6a010f7285155c6))
* composer commands — /goal, /mode, /help and user-invocable skills; the mode chip reaches the session ([#83](https://github.com/getmilpa/agent-workspace/issues/83)) ([dd849a1](https://github.com/getmilpa/agent-workspace/commit/dd849a101657e6369e6fd69a458ec3aaac15cbb7))
* conversation message pass — verdict rides the tool row, agent gets a system-toned bubble ([#70](https://github.com/getmilpa/agent-workspace/issues/70)) ([06dc720](https://github.com/getmilpa/agent-workspace/commit/06dc720fc846ed6700e25e61c5915eb3b787ce16))
* desktop polish — theme persists, inbox goes live, export shows the token budget, interrupted runs are flagged ([#75](https://github.com/getmilpa/agent-workspace/issues/75)) ([773aa38](https://github.com/getmilpa/agent-workspace/commit/773aa38da429f4ac28f09cc65232220ba3169856))
* **desktop:** the Desktop as the admin's guest — embed mode and the Agent section ([#87](https://github.com/getmilpa/agent-workspace/issues/87)) ([67fddfe](https://github.com/getmilpa/agent-workspace/commit/67fddfe3998833b6668d9f2bd4368381fac2163d))
* **desktop:** the Desktop behind the same door — desktop.middleware, assets exempt, a shell that knows it was shut ([#85](https://github.com/getmilpa/agent-workspace/issues/85)) ([835e629](https://github.com/getmilpa/agent-workspace/commit/835e6295bcff0538153a48968525bd9e14515f68))
* every conversation message is a Milpa Component (user, tool, task, system) ([#54](https://github.com/getmilpa/agent-workspace/issues/54)) ([23cb7ec](https://github.com/getmilpa/agent-workspace/commit/23cb7ec5b08de9db353b08e1ce9740289ad92e7c))
* implement the canonical Desktop wireframes with the real @milpa/design system (evidence/0479) ([5ed5120](https://github.com/getmilpa/agent-workspace/commit/5ed5120b8f150ff6e6ae0b2217c4460682016226))
* legible tool calls + a result-claim message ([#60](https://github.com/getmilpa/agent-workspace/issues/60)) ([220f6e6](https://github.com/getmilpa/agent-workspace/commit/220f6e647ffdf5b0751a9c8e78332c7cc1b8c860))
* **live:** persistent, derived and linked signals in the Desktop ([#32](https://github.com/getmilpa/agent-workspace/issues/32)) ([f56cf3f](https://github.com/getmilpa/agent-workspace/commit/f56cf3f70bb227ae863184715daa42aad89b57d9))
* **live:** the composer component emits before/after render events for plugins to extend ([#24](https://github.com/getmilpa/agent-workspace/issues/24)) ([aa85104](https://github.com/getmilpa/agent-workspace/commit/aa85104cb38dea2e471b107bc52445e51419cad1))
* **live:** the composer mode and the topbar mode are one shared signal ([#30](https://github.com/getmilpa/agent-workspace/issues/30)) ([290cda4](https://github.com/getmilpa/agent-workspace/commit/290cda4cbcd28f0ee11bcf2a91991c27e7b3f269))
* **live:** the composer uses the framework's remote field runtime (no Desktop JS) ([#28](https://github.com/getmilpa/agent-workspace/issues/28)) ([e1512cd](https://github.com/getmilpa/agent-workspace/commit/e1512cdef20a214e005db559ef338a5f81a3dd0d))
* **live:** wire the composer to the live endpoint — blur validates and re-paints a sibling (end to end) ([#26](https://github.com/getmilpa/agent-workspace/issues/26)) ([39103bb](https://github.com/getmilpa/agent-workspace/commit/39103bb76e3c1233c1638b4fed7b897ed31422fd))
* milpa/desktop-app — a Milpa app serves its own shell (decisions/0188) ([4fb0e78](https://github.com/getmilpa/agent-workspace/commit/4fb0e78c0447be35c466a4fa3722dc7d1d4c04c4))
* milpa/desktop-app becomes milpa/agent-workspace ([befc063](https://github.com/getmilpa/agent-workspace/commit/befc063a527eb1bcfcb59cb92e0cf27d6bc36b42))
* mutation and persistence — save settings, create sessions, round-trip to disk (evidence/0483) ([91a1a12](https://github.com/getmilpa/agent-workspace/commit/91a1a12adeb87492a65c4c634389505ed2adb661))
* run agent turns over HTTP with a live, collapsible thinking block ([#48](https://github.com/getmilpa/agent-workspace/issues/48)) ([0075eaa](https://github.com/getmilpa/agent-workspace/commit/0075eaaf6a044e67dcd3a6ac9414337bc9130b03))
* session counters are shared signals, projected live to every UI element ([#58](https://github.com/getmilpa/agent-workspace/issues/58)) ([eb2ff6f](https://github.com/getmilpa/agent-workspace/commit/eb2ff6f4eec6fe861a858c3b4ac2e972297fbbbc))
* **shell:** sticky composer, a typed message stream, real state, and session export ([#20](https://github.com/getmilpa/agent-workspace/issues/20)) ([32464ad](https://github.com/getmilpa/agent-workspace/commit/32464adb06cf615c99b8bcd08c4cde2d83f6ea9c))
* **shell:** the composer field is a milpa/live component — Milpa Components as the UI substrate ([#22](https://github.com/getmilpa/agent-workspace/issues/22)) ([684a04d](https://github.com/getmilpa/agent-workspace/commit/684a04d7fa77ea638f38ad3b7e866fd53147a81f))
* **shell:** wire the shell's interaction layer and brand it ([#18](https://github.com/getmilpa/agent-workspace/issues/18)) ([157a8a2](https://github.com/getmilpa/agent-workspace/commit/157a8a2e63a3e06c8b3ed6699bd3db2526da00bb))
* specialist agent roles, and a live preview of declared screens ([#79](https://github.com/getmilpa/agent-workspace/issues/79)) ([b9c803e](https://github.com/getmilpa/agent-workspace/commit/b9c803eccb81a423133437038b8296b2cee435af))
* the Activity tab is a pure Milpa Component ([#42](https://github.com/getmilpa/agent-workspace/issues/42)) ([aad14fa](https://github.com/getmilpa/agent-workspace/commit/aad14fa78619134b5ab6afb3b4c9f1b2621b43b9))
* the agent message is a component with foot tools (copy, regenerate) ([#52](https://github.com/getmilpa/agent-workspace/issues/52)) ([e42ff9d](https://github.com/getmilpa/agent-workspace/commit/e42ff9d16c0f8ea288f287918f95aa238bc87c35))
* the Capabilities pane shows installed + available, and installs with a click ([#71](https://github.com/getmilpa/agent-workspace/issues/71)) ([6a9ed93](https://github.com/getmilpa/agent-workspace/commit/6a9ed93011f467865f52cd5d3428942068e0ee3f))
* the composer's floating Context and Session panels (wireframe 3a, evidence/0485) ([2c13270](https://github.com/getmilpa/agent-workspace/commit/2c13270caaef7b332a2b7b25f1e022c10830f2b0))
* the consent gate as a reactive component — agent asks, human approves at a real origin (evidence/0477) ([8ad3547](https://github.com/getmilpa/agent-workspace/commit/8ad35479e38fda033e09ca51aa29def8eedf52f9))
* the consent gate is a pure Milpa Component (shell migration complete) ([#46](https://github.com/getmilpa/agent-workspace/issues/46)) ([2f8db42](https://github.com/getmilpa/agent-workspace/commit/2f8db4210d513f396e1df9f1a43842b6bef38d94))
* the Context tab is a pure Milpa Component ([#44](https://github.com/getmilpa/agent-workspace/issues/44)) ([6bd02fa](https://github.com/getmilpa/agent-workspace/commit/6bd02fac6231b2bbb4a2824c419e2f199f81315f))
* the conversation is a component; minimalist composer with a token count ([#56](https://github.com/getmilpa/agent-workspace/issues/56)) ([f174eb0](https://github.com/getmilpa/agent-workspace/commit/f174eb028ea85fa6d3e00351058dbc627b5a8108))
* the data seam — screens read real runtime data, and a Capabilities screen (evidence/0481) ([08f1700](https://github.com/getmilpa/agent-workspace/commit/08f1700e3b03d93373b3eeee36d0fcfade639330))
* the decisions inbox answers a declared graph, not only an agent's session ([#95](https://github.com/getmilpa/agent-workspace/issues/95)) ([e4f9236](https://github.com/getmilpa/agent-workspace/commit/e4f9236e1ac76fe3d9d2e57befb07424add3ee48))
* the Decisions pane is a live cross-session inbox of parked questions ([#73](https://github.com/getmilpa/agent-workspace/issues/73)) ([7a434eb](https://github.com/getmilpa/agent-workspace/commit/7a434ebc23d342101e3f10e8fbda2d6c8a89af31))
* the Desktop declares the components it brings ([#102](https://github.com/getmilpa/agent-workspace/issues/102)) ([9d4958b](https://github.com/getmilpa/agent-workspace/commit/9d4958b5ddf15f47608d9b6acde19b7f51f2a36e))
* the Desktop declares the Mercure hub it needs (StackProviderInterface) ([#81](https://github.com/getmilpa/agent-workspace/issues/81)) ([f05a449](https://github.com/getmilpa/agent-workspace/commit/f05a4494feda6c968b3d71db30699cb625a8418e))
* the live feed is a continuous SSE stream, not short-poll (evidence/0473) ([769a3d6](https://github.com/getmilpa/agent-workspace/commit/769a3d6914fcefa6f4712cdc741b0763153be575))
* the main tablist is a pure Milpa Component ([#38](https://github.com/getmilpa/agent-workspace/issues/38)) ([cda7189](https://github.com/getmilpa/agent-workspace/commit/cda71899ab67fcae1c25adce69b97c1c1996f0d7))
* the Milpa Desktop dashboard — the whole UI as reactive Milpa components (evidence/0478) ([e6312ff](https://github.com/getmilpa/agent-workspace/commit/e6312ff46b98feee31dae77f0bc296ded2fbeff5))
* the Settings action declares that it does not save ([#106](https://github.com/getmilpa/agent-workspace/issues/106)) ([b17181c](https://github.com/getmilpa/agent-workspace/commit/b17181c4cc8717b9730619b30e4691b2c23ba388))
* the Settings screen — same shell, mui components (wireframe 2c, evidence/0480) ([a96f41f](https://github.com/getmilpa/agent-workspace/commit/a96f41f4b2ff2f7a0bbc77ebe718bf10e6eb23e6))
* the shell is a reactive renderer — a client component runtime driven by the live feed (evidence/0476) ([a302db6](https://github.com/getmilpa/agent-workspace/commit/a302db68bb9f2de7ece5d633ee2516c901c66d77))
* the shell is extensible — other plugins contribute UI through an event ([ac50b9b](https://github.com/getmilpa/agent-workspace/commit/ac50b9b53900f454db9424041d0ace9182ecf212))
* the sidebar is a pure Milpa Component ([#34](https://github.com/getmilpa/agent-workspace/issues/34)) ([69bb6ff](https://github.com/getmilpa/agent-workspace/commit/69bb6ff38b1e7c49cb2ae8104a9175d1dc819dfd))
* the status bar shows the real provider token count, not an estimate ([#64](https://github.com/getmilpa/agent-workspace/issues/64)) ([ac62a2c](https://github.com/getmilpa/agent-workspace/commit/ac62a2c293216cb025ac967167e2e3e8a307de73))
* the thinking block breathes while the model reasons, then settles ([#68](https://github.com/getmilpa/agent-workspace/issues/68)) ([e8802ac](https://github.com/getmilpa/agent-workspace/commit/e8802ac14f29df4d794a1ff36fc4e93a9e710795))
* the thinking block is a real Milpa Component (conversation-as-components arc) ([#50](https://github.com/getmilpa/agent-workspace/issues/50)) ([5ecbe5e](https://github.com/getmilpa/agent-workspace/commit/5ecbe5e3f66ee2cb9f3f5ef5f8479c3b7d9f8860))
* the topbar is a pure Milpa Component ([#36](https://github.com/getmilpa/agent-workspace/issues/36)) ([c32f23d](https://github.com/getmilpa/agent-workspace/commit/c32f23dd422f2319c723133a25b9ee605ce1b3f2))
* the Work board is a pure Milpa Component ([#40](https://github.com/getmilpa/agent-workspace/issues/40)) ([886b5ca](https://github.com/getmilpa/agent-workspace/commit/886b5ca4da8a8e2a13395e69ed8e7f253dd33cb3))
* **views:** no behaviour left inline — the conversation, the composer, the turn and every screen are declared modules ([#91](https://github.com/getmilpa/agent-workspace/issues/91)) ([ded9fef](https://github.com/getmilpa/agent-workspace/commit/ded9fef495be757027f8db7e5aee829c7a739d02))
* **views:** the Agent is composed inside the panel — the iframe of 0210 is deleted ([#93](https://github.com/getmilpa/agent-workspace/issues/93)) ([acab135](https://github.com/getmilpa/agent-workspace/commit/acab1358768124c8f2a229792ec0e7e727c6e63c))
* **views:** the shell emits one runtime through LiveBoot, and eight surfaces become client modules ([#89](https://github.com/getmilpa/agent-workspace/issues/89)) ([ec9a43c](https://github.com/getmilpa/agent-workspace/commit/ec9a43c4b3fc138a0886d364d0263e7151c2dcdf))
* wire the live feed to a Mercure hub — the poll is gone when a hub is configured (evidence/0475) ([599203a](https://github.com/getmilpa/agent-workspace/commit/599203a9995e28f1f1892c743dd3760ab88adf96))
* work board drag-drop persists a card's new status to the session (evidence/0484) ([386b102](https://github.com/getmilpa/agent-workspace/commit/386b102e98f9524f1a2e16a6cabb6285a3e9f06f))


### Bug Fixes

* the composer field is seamless inside its box — one border, one authority ([#66](https://github.com/getmilpa/agent-workspace/issues/66)) ([6d32ac1](https://github.com/getmilpa/agent-workspace/commit/6d32ac1ad172ec69761f8f8fe39ebaa7ff186a9b))
* the Desktop's settings and session store live at the app root, never at the working directory ([#99](https://github.com/getmilpa/agent-workspace/issues/99)) ([589e13b](https://github.com/getmilpa/agent-workspace/commit/589e13b1d5ac8f6ae0219d92953f5924f6d07fb7))
* the inbox reads the graph's name from the key the engine actually sends ([#97](https://github.com/getmilpa/agent-workspace/issues/97)) ([a7013c2](https://github.com/getmilpa/agent-workspace/commit/a7013c2afaa6e3c5880f9085f2ac0a3bbfe93733))
* the live endpoint receives the principal the gate left on the request ([#104](https://github.com/getmilpa/agent-workspace/issues/104)) ([6b9f394](https://github.com/getmilpa/agent-workspace/commit/6b9f394bcc3876a6144db28ad45ed49de3e52d70))
* the plugin declares #[PluginMetadata] so the runtime can boot it ([b5361d5](https://github.com/getmilpa/agent-workspace/commit/b5361d53346b6ef13240adfebd4b11d116718755))
* the suggest still spoke the old name, and said the relationship backwards ([#3](https://github.com/getmilpa/agent-workspace/issues/3)) ([ebdcabb](https://github.com/getmilpa/agent-workspace/commit/ebdcabbfc792b650fe665b8de4a97725853e2c36))
* the token counter shows a labeled estimate, not a frozen zero ([#62](https://github.com/getmilpa/agent-workspace/issues/62)) ([faa54e7](https://github.com/getmilpa/agent-workspace/commit/faa54e7aa0bd46cf828660565d73287a3b5d690e))


### Miscellaneous Chores

* release milpa/desktop-app as 0.1.0 ([12a3598](https://github.com/getmilpa/agent-workspace/commit/12a35986847c5a2bebc08595fe81ad97723df63d))

## [0.53.1](https://github.com/getmilpa/desktop-app/compare/v0.53.0...v0.53.1) (2026-09-07)


### Bug Fixes

* the live endpoint receives the principal the gate left on the request ([#104](https://github.com/getmilpa/desktop-app/issues/104)) ([6b9f394](https://github.com/getmilpa/desktop-app/commit/6b9f394bcc3876a6144db28ad45ed49de3e52d70))

## [0.53.0](https://github.com/getmilpa/desktop-app/compare/v0.52.2...v0.53.0) (2026-09-06)


### Features

* the Desktop declares the components it brings ([#102](https://github.com/getmilpa/desktop-app/issues/102)) ([9d4958b](https://github.com/getmilpa/desktop-app/commit/9d4958b5ddf15f47608d9b6acde19b7f51f2a36e))

## [0.52.2](https://github.com/getmilpa/desktop-app/compare/v0.52.1...v0.52.2) (2026-09-06)


### Bug Fixes

* the Desktop's settings and session store live at the app root, never at the working directory ([#99](https://github.com/getmilpa/desktop-app/issues/99)) ([589e13b](https://github.com/getmilpa/desktop-app/commit/589e13b1d5ac8f6ae0219d92953f5924f6d07fb7))

## [0.52.1](https://github.com/getmilpa/desktop-app/compare/v0.52.0...v0.52.1) (2026-09-06)


### Bug Fixes

* the inbox reads the graph's name from the key the engine actually sends ([#97](https://github.com/getmilpa/desktop-app/issues/97)) ([a7013c2](https://github.com/getmilpa/desktop-app/commit/a7013c2afaa6e3c5880f9085f2ac0a3bbfe93733))

## [0.52.0](https://github.com/getmilpa/desktop-app/compare/v0.51.0...v0.52.0) (2026-09-06)


### Features

* the decisions inbox answers a declared graph, not only an agent's session ([#95](https://github.com/getmilpa/desktop-app/issues/95)) ([e4f9236](https://github.com/getmilpa/desktop-app/commit/e4f9236e1ac76fe3d9d2e57befb07424add3ee48))

## [0.51.0](https://github.com/getmilpa/desktop-app/compare/v0.50.0...v0.51.0) (2026-09-06)


### Features

* **views:** the Agent is composed inside the panel — the iframe of 0210 is deleted ([#93](https://github.com/getmilpa/desktop-app/issues/93)) ([acab135](https://github.com/getmilpa/desktop-app/commit/acab1358768124c8f2a229792ec0e7e727c6e63c))

## [0.50.0](https://github.com/getmilpa/desktop-app/compare/v0.49.0...v0.50.0) (2026-09-06)


### Features

* **views:** no behaviour left inline — the conversation, the composer, the turn and every screen are declared modules ([#91](https://github.com/getmilpa/desktop-app/issues/91)) ([ded9fef](https://github.com/getmilpa/desktop-app/commit/ded9fef495be757027f8db7e5aee829c7a739d02))

## [0.49.0](https://github.com/getmilpa/desktop-app/compare/v0.48.0...v0.49.0) (2026-09-06)


### Features

* **views:** the shell emits one runtime through LiveBoot, and eight surfaces become client modules ([#89](https://github.com/getmilpa/desktop-app/issues/89)) ([ec9a43c](https://github.com/getmilpa/desktop-app/commit/ec9a43c4b3fc138a0886d364d0263e7151c2dcdf))

## [0.48.0](https://github.com/getmilpa/desktop-app/compare/v0.47.0...v0.48.0) (2026-09-05)


### Features

* **desktop:** the Desktop as the admin's guest — embed mode and the Agent section ([#87](https://github.com/getmilpa/desktop-app/issues/87)) ([67fddfe](https://github.com/getmilpa/desktop-app/commit/67fddfe3998833b6668d9f2bd4368381fac2163d))

## [0.47.0](https://github.com/getmilpa/desktop-app/compare/v0.46.0...v0.47.0) (2026-09-05)


### Features

* **desktop:** the Desktop behind the same door — desktop.middleware, assets exempt, a shell that knows it was shut ([#85](https://github.com/getmilpa/desktop-app/issues/85)) ([835e629](https://github.com/getmilpa/desktop-app/commit/835e6295bcff0538153a48968525bd9e14515f68))

## [0.46.0](https://github.com/getmilpa/desktop-app/compare/v0.45.0...v0.46.0) (2026-09-04)


### Features

* composer commands — /goal, /mode, /help and user-invocable skills; the mode chip reaches the session ([#83](https://github.com/getmilpa/desktop-app/issues/83)) ([dd849a1](https://github.com/getmilpa/desktop-app/commit/dd849a101657e6369e6fd69a458ec3aaac15cbb7))

## [0.45.0](https://github.com/getmilpa/desktop-app/compare/v0.44.0...v0.45.0) (2026-09-04)


### Features

* the Desktop declares the Mercure hub it needs (StackProviderInterface) ([#81](https://github.com/getmilpa/desktop-app/issues/81)) ([f05a449](https://github.com/getmilpa/desktop-app/commit/f05a4494feda6c968b3d71db30699cb625a8418e))

## [0.44.0](https://github.com/getmilpa/desktop-app/compare/v0.43.0...v0.44.0) (2026-09-04)


### Features

* specialist agent roles, and a live preview of declared screens ([#79](https://github.com/getmilpa/desktop-app/issues/79)) ([b9c803e](https://github.com/getmilpa/desktop-app/commit/b9c803eccb81a423133437038b8296b2cee435af))

## [0.43.0](https://github.com/getmilpa/desktop-app/compare/v0.42.0...v0.43.0) (2026-09-04)


### Features

* a Skills surface — the skills the agent carries, and who may invoke each ([#77](https://github.com/getmilpa/desktop-app/issues/77)) ([dc9784d](https://github.com/getmilpa/desktop-app/commit/dc9784da6544f129dcd4897432c8d924da632e79))

## [0.42.0](https://github.com/getmilpa/desktop-app/compare/v0.41.0...v0.42.0) (2026-09-04)


### Features

* desktop polish — theme persists, inbox goes live, export shows the token budget, interrupted runs are flagged ([#75](https://github.com/getmilpa/desktop-app/issues/75)) ([773aa38](https://github.com/getmilpa/desktop-app/commit/773aa38da429f4ac28f09cc65232220ba3169856))

## [0.41.0](https://github.com/getmilpa/desktop-app/compare/v0.40.0...v0.41.0) (2026-09-04)


### Features

* the Decisions pane is a live cross-session inbox of parked questions ([#73](https://github.com/getmilpa/desktop-app/issues/73)) ([7a434eb](https://github.com/getmilpa/desktop-app/commit/7a434ebc23d342101e3f10e8fbda2d6c8a89af31))

## [0.40.0](https://github.com/getmilpa/desktop-app/compare/v0.39.0...v0.40.0) (2026-09-04)


### Features

* the Capabilities pane shows installed + available, and installs with a click ([#71](https://github.com/getmilpa/desktop-app/issues/71)) ([6a9ed93](https://github.com/getmilpa/desktop-app/commit/6a9ed93011f467865f52cd5d3428942068e0ee3f))

## [0.39.0](https://github.com/getmilpa/desktop-app/compare/v0.38.1...v0.39.0) (2026-09-04)


### Features

* conversation message pass — verdict rides the tool row, agent gets a system-toned bubble ([#70](https://github.com/getmilpa/desktop-app/issues/70)) ([06dc720](https://github.com/getmilpa/desktop-app/commit/06dc720fc846ed6700e25e61c5915eb3b787ce16))
* the thinking block breathes while the model reasons, then settles ([#68](https://github.com/getmilpa/desktop-app/issues/68)) ([e8802ac](https://github.com/getmilpa/desktop-app/commit/e8802ac14f29df4d794a1ff36fc4e93a9e710795))

## [0.38.1](https://github.com/getmilpa/desktop-app/compare/v0.38.0...v0.38.1) (2026-09-04)


### Bug Fixes

* the composer field is seamless inside its box — one border, one authority ([#66](https://github.com/getmilpa/desktop-app/issues/66)) ([6d32ac1](https://github.com/getmilpa/desktop-app/commit/6d32ac1ad172ec69761f8f8fe39ebaa7ff186a9b))

## [0.38.0](https://github.com/getmilpa/desktop-app/compare/v0.37.1...v0.38.0) (2026-09-04)


### Features

* the status bar shows the real provider token count, not an estimate ([#64](https://github.com/getmilpa/desktop-app/issues/64)) ([ac62a2c](https://github.com/getmilpa/desktop-app/commit/ac62a2c293216cb025ac967167e2e3e8a307de73))

## [0.37.1](https://github.com/getmilpa/desktop-app/compare/v0.37.0...v0.37.1) (2026-09-04)


### Bug Fixes

* the token counter shows a labeled estimate, not a frozen zero ([#62](https://github.com/getmilpa/desktop-app/issues/62)) ([faa54e7](https://github.com/getmilpa/desktop-app/commit/faa54e7aa0bd46cf828660565d73287a3b5d690e))

## [0.37.0](https://github.com/getmilpa/desktop-app/compare/v0.36.0...v0.37.0) (2026-09-04)


### Features

* legible tool calls + a result-claim message ([#60](https://github.com/getmilpa/desktop-app/issues/60)) ([220f6e6](https://github.com/getmilpa/desktop-app/commit/220f6e647ffdf5b0751a9c8e78332c7cc1b8c860))

## [0.36.0](https://github.com/getmilpa/desktop-app/compare/v0.35.0...v0.36.0) (2026-09-04)


### Features

* session counters are shared signals, projected live to every UI element ([#58](https://github.com/getmilpa/desktop-app/issues/58)) ([eb2ff6f](https://github.com/getmilpa/desktop-app/commit/eb2ff6f4eec6fe861a858c3b4ac2e972297fbbbc))

## [0.35.0](https://github.com/getmilpa/desktop-app/compare/v0.34.0...v0.35.0) (2026-09-04)


### Features

* the conversation is a component; minimalist composer with a token count ([#56](https://github.com/getmilpa/desktop-app/issues/56)) ([f174eb0](https://github.com/getmilpa/desktop-app/commit/f174eb028ea85fa6d3e00351058dbc627b5a8108))

## [0.34.0](https://github.com/getmilpa/desktop-app/compare/v0.33.0...v0.34.0) (2026-09-04)


### Features

* every conversation message is a Milpa Component (user, tool, task, system) ([#54](https://github.com/getmilpa/desktop-app/issues/54)) ([23cb7ec](https://github.com/getmilpa/desktop-app/commit/23cb7ec5b08de9db353b08e1ce9740289ad92e7c))

## [0.33.0](https://github.com/getmilpa/desktop-app/compare/v0.32.0...v0.33.0) (2026-09-04)


### Features

* the agent message is a component with foot tools (copy, regenerate) ([#52](https://github.com/getmilpa/desktop-app/issues/52)) ([e42ff9d](https://github.com/getmilpa/desktop-app/commit/e42ff9d16c0f8ea288f287918f95aa238bc87c35))

## [0.32.0](https://github.com/getmilpa/desktop-app/compare/v0.31.0...v0.32.0) (2026-09-04)


### Features

* the thinking block is a real Milpa Component (conversation-as-components arc) ([#50](https://github.com/getmilpa/desktop-app/issues/50)) ([5ecbe5e](https://github.com/getmilpa/desktop-app/commit/5ecbe5e3f66ee2cb9f3f5ef5f8479c3b7d9f8860))

## [0.31.0](https://github.com/getmilpa/desktop-app/compare/v0.30.0...v0.31.0) (2026-09-04)


### Features

* run agent turns over HTTP with a live, collapsible thinking block ([#48](https://github.com/getmilpa/desktop-app/issues/48)) ([0075eaa](https://github.com/getmilpa/desktop-app/commit/0075eaaf6a044e67dcd3a6ac9414337bc9130b03))

## [0.30.0](https://github.com/getmilpa/desktop-app/compare/v0.29.0...v0.30.0) (2026-09-03)


### Features

* the consent gate is a pure Milpa Component (shell migration complete) ([#46](https://github.com/getmilpa/desktop-app/issues/46)) ([2f8db42](https://github.com/getmilpa/desktop-app/commit/2f8db4210d513f396e1df9f1a43842b6bef38d94))

## [0.29.0](https://github.com/getmilpa/desktop-app/compare/v0.28.0...v0.29.0) (2026-09-03)


### Features

* the Context tab is a pure Milpa Component ([#44](https://github.com/getmilpa/desktop-app/issues/44)) ([6bd02fa](https://github.com/getmilpa/desktop-app/commit/6bd02fac6231b2bbb4a2824c419e2f199f81315f))

## [0.28.0](https://github.com/getmilpa/desktop-app/compare/v0.27.0...v0.28.0) (2026-09-03)


### Features

* the Activity tab is a pure Milpa Component ([#42](https://github.com/getmilpa/desktop-app/issues/42)) ([aad14fa](https://github.com/getmilpa/desktop-app/commit/aad14fa78619134b5ab6afb3b4c9f1b2621b43b9))

## [0.27.0](https://github.com/getmilpa/desktop-app/compare/v0.26.0...v0.27.0) (2026-09-03)


### Features

* the Work board is a pure Milpa Component ([#40](https://github.com/getmilpa/desktop-app/issues/40)) ([886b5ca](https://github.com/getmilpa/desktop-app/commit/886b5ca4da8a8e2a13395e69ed8e7f253dd33cb3))

## [0.26.0](https://github.com/getmilpa/desktop-app/compare/v0.25.0...v0.26.0) (2026-09-03)


### Features

* the main tablist is a pure Milpa Component ([#38](https://github.com/getmilpa/desktop-app/issues/38)) ([cda7189](https://github.com/getmilpa/desktop-app/commit/cda71899ab67fcae1c25adce69b97c1c1996f0d7))

## [0.25.0](https://github.com/getmilpa/desktop-app/compare/v0.24.0...v0.25.0) (2026-09-03)


### Features

* the topbar is a pure Milpa Component ([#36](https://github.com/getmilpa/desktop-app/issues/36)) ([c32f23d](https://github.com/getmilpa/desktop-app/commit/c32f23dd422f2319c723133a25b9ee605ce1b3f2))

## [0.24.0](https://github.com/getmilpa/desktop-app/compare/v0.23.0...v0.24.0) (2026-09-03)


### Features

* the sidebar is a pure Milpa Component ([#34](https://github.com/getmilpa/desktop-app/issues/34)) ([69bb6ff](https://github.com/getmilpa/desktop-app/commit/69bb6ff38b1e7c49cb2ae8104a9175d1dc819dfd))

## [0.23.0](https://github.com/getmilpa/desktop-app/compare/v0.22.0...v0.23.0) (2026-09-03)


### Features

* **live:** persistent, derived and linked signals in the Desktop ([#32](https://github.com/getmilpa/desktop-app/issues/32)) ([f56cf3f](https://github.com/getmilpa/desktop-app/commit/f56cf3f70bb227ae863184715daa42aad89b57d9))

## [0.22.0](https://github.com/getmilpa/desktop-app/compare/v0.21.0...v0.22.0) (2026-09-03)


### Features

* **live:** the composer mode and the topbar mode are one shared signal ([#30](https://github.com/getmilpa/desktop-app/issues/30)) ([290cda4](https://github.com/getmilpa/desktop-app/commit/290cda4cbcd28f0ee11bcf2a91991c27e7b3f269))

## [0.21.0](https://github.com/getmilpa/desktop-app/compare/v0.20.0...v0.21.0) (2026-09-03)


### Features

* **live:** the composer uses the framework's remote field runtime (no Desktop JS) ([#28](https://github.com/getmilpa/desktop-app/issues/28)) ([e1512cd](https://github.com/getmilpa/desktop-app/commit/e1512cdef20a214e005db559ef338a5f81a3dd0d))

## [0.20.0](https://github.com/getmilpa/desktop-app/compare/v0.19.0...v0.20.0) (2026-09-03)


### Features

* **live:** wire the composer to the live endpoint — blur validates and re-paints a sibling (end to end) ([#26](https://github.com/getmilpa/desktop-app/issues/26)) ([39103bb](https://github.com/getmilpa/desktop-app/commit/39103bb76e3c1233c1638b4fed7b897ed31422fd))

## [0.19.0](https://github.com/getmilpa/desktop-app/compare/v0.18.0...v0.19.0) (2026-09-03)


### Features

* **live:** the composer component emits before/after render events for plugins to extend ([#24](https://github.com/getmilpa/desktop-app/issues/24)) ([aa85104](https://github.com/getmilpa/desktop-app/commit/aa85104cb38dea2e471b107bc52445e51419cad1))

## [0.18.0](https://github.com/getmilpa/desktop-app/compare/v0.17.0...v0.18.0) (2026-09-03)


### Features

* **shell:** the composer field is a milpa/live component — Milpa Components as the UI substrate ([#22](https://github.com/getmilpa/desktop-app/issues/22)) ([684a04d](https://github.com/getmilpa/desktop-app/commit/684a04d7fa77ea638f38ad3b7e866fd53147a81f))

## [0.17.0](https://github.com/getmilpa/desktop-app/compare/v0.16.0...v0.17.0) (2026-09-03)


### Features

* **shell:** sticky composer, a typed message stream, real state, and session export ([#20](https://github.com/getmilpa/desktop-app/issues/20)) ([32464ad](https://github.com/getmilpa/desktop-app/commit/32464adb06cf615c99b8bcd08c4cde2d83f6ea9c))

## [0.16.0](https://github.com/getmilpa/desktop-app/compare/v0.15.0...v0.16.0) (2026-09-03)


### Features

* **shell:** wire the shell's interaction layer and brand it ([#18](https://github.com/getmilpa/desktop-app/issues/18)) ([157a8a2](https://github.com/getmilpa/desktop-app/commit/157a8a2e63a3e06c8b3ed6699bd3db2526da00bb))

## [0.15.0](https://github.com/getmilpa/desktop-app/compare/v0.14.0...v0.15.0) (2026-09-03)


### Features

* the composer's floating Context and Session panels (wireframe 3a, evidence/0485) ([2c13270](https://github.com/getmilpa/desktop-app/commit/2c13270caaef7b332a2b7b25f1e022c10830f2b0))

## [0.14.0](https://github.com/getmilpa/desktop-app/compare/v0.13.0...v0.14.0) (2026-09-03)


### Features

* work board drag-drop persists a card's new status to the session (evidence/0484) ([386b102](https://github.com/getmilpa/desktop-app/commit/386b102e98f9524f1a2e16a6cabb6285a3e9f06f))

## [0.13.0](https://github.com/getmilpa/desktop-app/compare/v0.12.0...v0.13.0) (2026-09-03)


### Features

* mutation and persistence — save settings, create sessions, round-trip to disk (evidence/0483) ([91a1a12](https://github.com/getmilpa/desktop-app/commit/91a1a12adeb87492a65c4c634389505ed2adb661))

## [0.12.0](https://github.com/getmilpa/desktop-app/compare/v0.11.0...v0.12.0) (2026-09-03)


### Features

* all wireframe screens on real data — Auth, Work board, Audit, sessions, counters (evidence/0482) ([c1e8519](https://github.com/getmilpa/desktop-app/commit/c1e85190fb2159c25127d5d5c6a010f7285155c6))

## [0.11.0](https://github.com/getmilpa/desktop-app/compare/v0.10.0...v0.11.0) (2026-09-03)


### Features

* the data seam — screens read real runtime data, and a Capabilities screen (evidence/0481) ([08f1700](https://github.com/getmilpa/desktop-app/commit/08f1700e3b03d93373b3eeee36d0fcfade639330))

## [0.10.0](https://github.com/getmilpa/desktop-app/compare/v0.9.0...v0.10.0) (2026-09-03)


### Features

* the Settings screen — same shell, mui components (wireframe 2c, evidence/0480) ([a96f41f](https://github.com/getmilpa/desktop-app/commit/a96f41f4b2ff2f7a0bbc77ebe718bf10e6eb23e6))

## [0.9.0](https://github.com/getmilpa/desktop-app/compare/v0.8.0...v0.9.0) (2026-09-03)


### Features

* implement the canonical Desktop wireframes with the real @milpa/design system (evidence/0479) ([5ed5120](https://github.com/getmilpa/desktop-app/commit/5ed5120b8f150ff6e6ae0b2217c4460682016226))

## [0.8.0](https://github.com/getmilpa/desktop-app/compare/v0.7.0...v0.8.0) (2026-09-03)


### Features

* the Milpa Desktop dashboard — the whole UI as reactive Milpa components (evidence/0478) ([e6312ff](https://github.com/getmilpa/desktop-app/commit/e6312ff46b98feee31dae77f0bc296ded2fbeff5))

## [0.7.0](https://github.com/getmilpa/desktop-app/compare/v0.6.0...v0.7.0) (2026-09-03)


### Features

* the consent gate as a reactive component — agent asks, human approves at a real origin (evidence/0477) ([8ad3547](https://github.com/getmilpa/desktop-app/commit/8ad35479e38fda033e09ca51aa29def8eedf52f9))

## [0.6.0](https://github.com/getmilpa/desktop-app/compare/v0.5.0...v0.6.0) (2026-09-03)


### Features

* the shell is a reactive renderer — a client component runtime driven by the live feed (evidence/0476) ([a302db6](https://github.com/getmilpa/desktop-app/commit/a302db68bb9f2de7ece5d633ee2516c901c66d77))

## [0.5.0](https://github.com/getmilpa/desktop-app/compare/v0.4.0...v0.5.0) (2026-09-03)


### Features

* wire the live feed to a Mercure hub — the poll is gone when a hub is configured (evidence/0475) ([599203a](https://github.com/getmilpa/desktop-app/commit/599203a9995e28f1f1892c743dd3760ab88adf96))

## [0.4.0](https://github.com/getmilpa/desktop-app/compare/v0.3.0...v0.4.0) (2026-09-03)


### Features

* the live feed is a continuous SSE stream, not short-poll (evidence/0473) ([769a3d6](https://github.com/getmilpa/desktop-app/commit/769a3d6914fcefa6f4712cdc741b0763153be575))

## [0.3.0](https://github.com/getmilpa/desktop-app/compare/v0.2.0...v0.3.0) (2026-09-03)


### Features

* a live event feed — plugins push shell changes to the browser over SSE ([dd5aba3](https://github.com/getmilpa/desktop-app/commit/dd5aba320beda47d5e7eb9d1276bb04a338e37b5))

## [0.2.0](https://github.com/getmilpa/desktop-app/compare/v0.1.1...v0.2.0) (2026-09-03)


### Features

* the shell is extensible — other plugins contribute UI through an event ([ac50b9b](https://github.com/getmilpa/desktop-app/commit/ac50b9b53900f454db9424041d0ace9182ecf212))

## [0.1.1](https://github.com/getmilpa/desktop-app/compare/v0.1.0...v0.1.1) (2026-09-03)


### Bug Fixes

* the plugin declares #[PluginMetadata] so the runtime can boot it ([b5361d5](https://github.com/getmilpa/desktop-app/commit/b5361d53346b6ef13240adfebd4b11d116718755))

## 0.1.0 (2026-09-03)


### Features

* milpa/desktop-app — a Milpa app serves its own shell (decisions/0188) ([4fb0e78](https://github.com/getmilpa/desktop-app/commit/4fb0e78c0447be35c466a4fa3722dc7d1d4c04c4))


### Miscellaneous Chores

* release milpa/desktop-app as 0.1.0 ([12a3598](https://github.com/getmilpa/desktop-app/commit/12a35986847c5a2bebc08595fe81ad97723df63d))

## [Unreleased]

### Added
- First slice (greenhouse decisions/0188): `DesktopAppPlugin` — a plugin that SERVES the app's own
  shell over HTTP at `GET /desktop`, so an Electron or browser host loads the UI at a real origin
  instead of a `file://` renderer. The served shell shares its origin with the app's `/webauthn/*`
  doors, so the passkey ceremony runs in-origin. `ShellController` serves the shell; the reactive
  event bus (websockets / milpa/mercure), the UI events other plugins hook, and the full renderer
  migration are the named arc.
