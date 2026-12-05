import { Controller } from '@hotwired/stimulus';

const OTHER_TEAM = '__jiny';
const PLACEHOLDERS = {
    fifa: 'třeba SK Slavia Praha',
    nhl: 'třeba tým z jiné ligy, který je ve hře',
};
const EMAIL = /^[^@\s]+@[^@\s]+\.[^@\s]+$/;
const FULL = 'Tahle soutěž je už plná.';
const TEAM_TAKEN = 'Tenhle tým si mezitím někdo zarezervoval, vyber prosím jiný.';

/*
 * Registration form (#prihlaska).
 * - The game select switches the page theme and the team options (free teams of both games come in
 *   data-registration-free-teams-value) and clears the chosen team.
 * - „Jiný tým“ shows the custom team field.
 * - The first checks of design-brief §2.8 run before submit, with the same messages as the server.
 *   The server repeats all of them and adds the ones that need the database.
 * - A full competition (24 players) shows its notice and disables the submit button.
 * - After each auto-refresh of the teams frame the free teams of the page's game are updated in the select
 *   (the form itself is outside the frames and is never reset). A chosen team that got taken meanwhile is
 *   dropped with the server's message.
 */
export default class extends Controller {
    static targets = ['game', 'team', 'otherRow', 'other', 'firstName', 'lastName', 'email', 'nickname', 'age', 'parentalConsent', 'gdprConsent', 'error', 'full', 'submit'];

    static values = { freeTeams: Object, full: Object };

    connect() {
        // After a failed submit the server may render the form for the other game than the page.
        this.applyTheme(this.gameTarget.value);
        this.onFrameRender = this.frameRendered.bind(this);
        document.addEventListener('turbo:frame-render', this.onFrameRender);
    }

    disconnect() {
        document.removeEventListener('turbo:frame-render', this.onFrameRender);
    }

    changeGame() {
        const game = this.gameTarget.value;
        this.applyTheme(game);
        this.fillTeams(game);
        this.teamTarget.value = '';
        this.otherTarget.value = '';
        this.otherTarget.placeholder = PLACEHOLDERS[game] || PLACEHOLDERS.fifa;
        this.changeTeam();
        this.showFull();
    }

    frameRendered(event) {
        const data = event.target.id === 'teams' ? event.target.querySelector('[data-free-teams]') : null;
        if (!data) {
            return;
        }
        try {
            this.freeTeamsValue = { ...this.freeTeamsValue, ...JSON.parse(data.dataset.freeTeams) };
            this.fullValue = { ...this.fullValue, ...JSON.parse(data.dataset.full) };
        } catch {
            return;
        }
        this.showFull();
        // Never rebuild the options under an open dropdown; the next refresh does it.
        if (document.activeElement === this.teamTarget) {
            return;
        }
        const chosen = this.teamTarget.value;
        this.fillTeams(this.gameTarget.value);
        if (chosen && !Array.from(this.teamTarget.options).some((option) => option.value === chosen)) {
            this.teamTarget.value = '';
            this.showError(TEAM_TAKEN);
        } else {
            this.teamTarget.value = chosen;
        }
    }

    showFull() {
        const full = Boolean(this.fullValue[this.gameTarget.value]);
        this.fullTarget.hidden = !full;
        this.submitTarget.disabled = full;
    }

    changeTeam() {
        this.otherRowTarget.hidden = this.teamTarget.value !== OTHER_TEAM;
    }

    clearError(event) {
        if (event && event.target === this.errorTarget) {
            return;
        }
        this.errorTarget.hidden = true;
        this.errorTarget.textContent = '';
    }

    validate(event) {
        const message = this.firstError();
        if (message === null) {
            return;
        }
        event.preventDefault();
        event.stopImmediatePropagation();
        this.showError(message);
        this.errorTarget.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }

    showError(message) {
        this.errorTarget.textContent = message;
        this.errorTarget.hidden = false;
    }

    firstError() {
        const value = (target) => target.value.trim();
        if (this.fullValue[this.gameTarget.value]) {
            return FULL;
        }
        if (!value(this.firstNameTarget) || !value(this.lastNameTarget)) {
            return 'Vyplň jméno a příjmení.';
        }
        if (!EMAIL.test(value(this.emailTarget))) {
            return 'Zkontroluj e-mail.';
        }
        if (!value(this.nicknameTarget)) {
            return 'Vyplň přezdívku (PSN).';
        }
        if (!this.teamTarget.value) {
            return 'Vyber tým, za který chceš hrát.';
        }
        if (this.teamTarget.value === OTHER_TEAM && !value(this.otherTarget)) {
            return 'Napiš, za jaký tým chceš hrát.';
        }
        const age = parseInt(value(this.ageTarget), 10);
        if (age && age < 18 && !this.parentalConsentTarget.checked) {
            return 'Hráči do 18 let potřebují souhlas rodiče, zaškrtni ho prosím.';
        }
        if (!this.gdprConsentTarget.checked) {
            return 'Potvrď souhlas se zpracováním osobních údajů.';
        }

        return null;
    }

    fillTeams(game) {
        const teams = this.freeTeamsValue[game] || [];
        const select = this.teamTarget;
        const first = select.options[0];
        const other = select.querySelector(`option[value="${OTHER_TEAM}"]`);
        select.replaceChildren(first, ...teams.map((team) => new Option(team.name, team.code)), other);
    }

    applyTheme(game) {
        const body = document.body;
        body.classList.toggle('theme-nhl', game === 'nhl');
        body.classList.toggle('theme-fifa', game !== 'nhl');
    }
}
