/*
 * PulsoIcon motion (pulsoicon.com, ISC) for the few icons marked
 * data-icon-play (the tab bar, Home's three big buttons, the chat button):
 * each plays once when the page opens and again when its button or link is
 * tapped. The other icons are the same drawings, standing still.
 * Loaded by ui.js only on pages that have such an icon; phones set to
 * reduce motion keep every icon still.
 */
import { iconFrame } from 'pulsoicon-core/frame';
import { playIcon } from 'pulsoicon-core/dom';
import { House } from 'pulsoicon-core/icons/house';
import { BusFront } from 'pulsoicon-core/icons/bus-front';
import { Calculator } from 'pulsoicon-core/icons/calculator';
import { Megaphone } from 'pulsoicon-core/icons/megaphone';
import { MessageSquareMore } from 'pulsoicon-core/icons/message-square-more';

const DATA = { home: House, bus: BusFront, calculator: Calculator, megaphone: Megaphone, chat: MessageSquareMore };
const players = new WeakMap();

function playerFor(svg) {
    if (players.has(svg)) return players.get(svg);
    const data = DATA[svg.dataset.iconPlay];
    let player = null;
    try {
        if (data) player = playIcon(svg, iconFrame(data, { maskId: 'pi' }), { autoAnimated: false });
    } catch (e) {
        player = null; // markup and drawing differ: leave the icon still
    }
    players.set(svg, player);
    return player;
}

const play = (svg) => playerFor(svg)?.startAnimation();

// Once when the page opens, one after another.
document.querySelectorAll('svg[data-icon-play]').forEach((svg, i) => {
    if (svg.closest('[hidden]')) return;
    setTimeout(() => play(svg), 150 + i * 70);
});

// Again when tapped.
document.addEventListener('pointerdown', (event) => {
    const trigger = event.target.closest('a, button');
    trigger?.querySelectorAll('svg[data-icon-play]').forEach(play);
});

// The tab bar's red circle takes the tapped tab's icon: play it as it arrives.
document.querySelectorAll('[data-tab-bead]').forEach((bead) => {
    new MutationObserver(() => {
        const svg = bead.querySelector('svg[data-icon-play]');
        if (svg) play(svg);
    }).observe(bead, { childList: true });
});
