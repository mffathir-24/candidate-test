'use strict';

/** ============================ Beam Analysis Data Type ============================ */

/**
 * Beam material specification.
 *
 * @param {String} name         Material name
 * @param {Object} properties   Material properties {EI : 0, GA : 0, ....}
 */
class Material {
    constructor(name, properties) {
        this.name = name;
        this.properties = properties;
    }
}

/**
 *
 * @param {Number} primarySpan          Beam primary span length
 * @param {Number} secondarySpan        Beam secondary span length
 * @param {Material} material           Beam material object
 */
class Beam {
    constructor(primarySpan, secondarySpan, material) {
        this.primarySpan = primarySpan;
        this.secondarySpan = secondarySpan;
        this.material = material;
    }
}

/** ============================ Beam Analysis Class ============================ */

class BeamAnalysis {
    constructor() {
        this.options = {
            condition: 'simply-supported'
        };

        this.analyzer = {
            'simply-supported': new BeamAnalysis.analyzer.simplySupported(),
            'two-span-unequal': new BeamAnalysis.analyzer.twoSpanUnequal()
        };
    }
    /**
     *
     * @param {Beam} beam
     * @param {Number} load
     */
    getDeflection(beam, load, condition) {
        var analyzer = this.analyzer[condition];

        if (analyzer) {
            return {
                beam: beam,
                load: load,
                equation: analyzer.getDeflectionEquation(beam, load)
            };
        } else {
            throw new Error('Invalid condition');
        }
    }
    getBendingMoment(beam, load, condition) {
        var analyzer = this.analyzer[condition];

        if (analyzer) {
            return {
                beam: beam,
                load: load,
                equation: analyzer.getBendingMomentEquation(beam, load)
            };
        } else {
            throw new Error('Invalid condition');
        }
    }
    getShearForce(beam, load, condition) {
        var analyzer = this.analyzer[condition];

        if (analyzer) {
            return {
                beam: beam,
                load: load,
                equation: analyzer.getShearForceEquation(beam, load)
            };
        } else {
            throw new Error('Invalid condition');
        }
    }
}


/** ============================ Beam Analysis Analyzer ============================ */

/**
 * Available analyzers for different conditions
 */
BeamAnalysis.analyzer = {};

/**
 * Calculate deflection, bending stress and shear stress for a simply supported beam
 *
 * @param {Beam}   beam   The beam object
 * @param {Number}  load    The applied load
 */
BeamAnalysis.analyzer.simplySupported = class {
    getDeflectionEquation(beam, load) {
        var w  = load;
        var L  = beam.primarySpan;
        var EI = beam.material.properties.EI / 1e9;
        var j2 = beam.material.properties.j2 || 1;

        return function (x) {
            var delta = -((w * x) / (24 * EI))
                        * (Math.pow(L, 3) - 2 * L * x * x + Math.pow(x, 3))
                        * j2 * 1000;
            return { x, y: delta };
        };
    }
 
    getBendingMomentEquation(beam, load) {
        var w = load;
        var L = beam.primarySpan;

        return function (x) {
            var M = -((w * x / 2) * (L - x));
            return { x, y: M };
        };
    }
 
    getShearForceEquation(beam, load) {
        var w  = load;
        var L  = beam.primarySpan;
        var R1 = w * L / 2;
 
        return function (x) {
            var V = R1 - w * x;
            return { x, y: V };
        };
    }
};


/**
 * Calculate deflection, bending stress and shear stress for a beam with two spans of equal condition
 *
 * @param {Beam}   beam   The beam object
 * @param {Number}  load    The applied load
 */
BeamAnalysis.analyzer.twoSpanUnequal = class {
    _reactions(beam, load) {
        var w  = load;
        var L1 = beam.primarySpan;
        var L2 = beam.secondarySpan;

        var M_B = -w * (Math.pow(L1, 3) + Math.pow(L2, 3)) / (8 * (L1 + L2));

        var R1 = M_B / L1 + (w * L1) / 2;

        var R3 = M_B / L2 + (w * L2) / 2;

        var R2 = w * L1 + w * L2 - R1 - R3;

        console.log(R1, R2, R3)

        return { R1, R2, R3, M_B };
    }

    getShearForceEquation(beam, load) {
        var w  = load;
        var L1 = beam.primarySpan;
        var L2 = beam.secondarySpan;
        var L  = L1 + L2;
        var { R1, R2 } = this._reactions(beam, load);

        var eps = 1e-9; // tolerance untuk floating point

        var equation = function (x, fromRight = false) {
            var V;

            if (Math.abs(x) < eps) {
                // x = 0
                V = R1;

            } else if (x > eps && x < L1 - eps) {
                // 0 < x < L1
                V = R1 - (w * x);

            } else if (Math.abs(x - L1) < eps && !fromRight) {
                // x = L1 dari KIRI
                V = R1 - (w * L1);

            } else if (Math.abs(x - L1) < eps && fromRight) {
                // x = L1 dari KANAN
                V = R1 + R2 - (w * L1);

            } else if (x > L1 + eps && x < L - eps) {
                // L1 < x < L
                V = R1 + R2 - (w * x);

            } else if (Math.abs(x - L) < eps) {
                // x = L
                V = R1 + R2 - (w * L);

            } else {
                // fallback untuk nilai edge lainnya
                V = x < L1 ? R1 - (w * x) : R1 + R2 - (w * x);
            }

            return { x, y: V };
        };

        equation.discontinuities = [L1];
        equation.L1 = L1;

        return equation;
    }

    getBendingMomentEquation(beam, load) {
        var w  = load;
        var L1 = beam.primarySpan;
        var { R1, R2 } = this._reactions(beam, load);

        return function (x) {
            var M;
            if (x <= L1) {
                M = (w * x * x) / 2 - (R1 * x);
            } else {
                M = (w * x * x) / 2 - (R1 * x) - (R2 * (x - L1));
            }
            return { x, y: M };
        };
    }

    getDeflectionEquation(beam, load) {
        var w  = load;
        var L1 = beam.primarySpan;
        var EI = beam.material.properties.EI / 1e9;
        var j2 = beam.material.properties.j2 || 2;

        var { R1, R2 } = this._reactions(beam, load);

        return function (x) {
            var delta;

            if (x <= L1) {
                delta = (x / (24 * EI)) * (
                    4 * R1 * x * x
                    - w * Math.pow(x, 3)
                    + w * Math.pow(L1, 3)
                    - 4 * R1 * Math.pow(L1, 2)
                );

            } else {
                delta = (
                    (R1 * x / 6) * (x * x - L1 * L1)
                    + (R2 * x / 6) * (x * x - 3 * L1 * x + 3 * L1 * L1)
                    - (R2 * Math.pow(L1, 3)) / 6
                    - (w * x / 24) * (Math.pow(x, 3) - Math.pow(L1, 3))
                ) / EI;
            }

            var delta_mm = delta * 1000 * j2;
            
            return { x, y: delta_mm };
        };
    }
};