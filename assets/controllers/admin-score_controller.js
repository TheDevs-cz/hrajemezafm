import { Controller } from '@hotwired/stimulus';

/*
 * Bracket result form: the overtime / penalty winner choice only matters for a draw, so it is shown only when
 * both scores are filled in and equal. Without JS the choice is always visible and ignored for a non-draw.
 */
/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static targets = ['score', 'tie'];

    connect() {
        this.update();
    }

    update() {
        const [home, away] = this.scoreTargets.map((input) => input.value.trim());
        this.tieTarget.hidden = !(home !== '' && away !== '' && Number(home) === Number(away));
    }
}
