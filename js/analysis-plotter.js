'use strict';

/**
 * Plot result from the beam analysis calculation into a graph
 */
class AnalysisPlotter {
    constructor(container) {
        this.container = container;
        this.chart = null;
    }

    /**
     * Plot equation.
     *
     * @param {Object{beam : Beam, load : float, equation: Function}}  The equation data
     */
    plot(data) {
        console.log('Plotting data : ', data);

        var beam     = data.beam;
        var equation = data.equation;
        var L        = beam.primarySpan + (beam.secondarySpan || 0);
        var n        = 200;
        var points   = [];

        if (equation.L1 !== undefined) {
            points = this._generateDiscontinuousPoints(equation, L, n);
        } else {
            var L1 = beam.primarySpan;
            var injectedL1 = false;

            for (var i = 0; i <= n; i++) {
                var x = (i / n) * L;
                x = parseFloat(x.toFixed(10));

                if (!injectedL1 && x > L1) {
                    var rL1 = equation(L1);
                    points.push({ x: rL1.x, y: rL1.y });
                    injectedL1 = true;
                }
                
                if (Math.abs(x - L1) < 1e-9) {
                    injectedL1 = true;
                }

                var r = equation(x);
                points.push({ x: r.x, y: r.y });
            }
        }

        this._render(points);
    }

    _generateDiscontinuousPoints(equation, totalLength, steps) {
        var points   = [];
        var dx       = totalLength / steps;
        var L1       = equation.L1;
        var injected = false;

        for (var i = 0; i <= steps; i++) {
            var x = parseFloat((i * dx).toFixed(10));

            if (!injected && x >= L1) {
                points.push(equation(L1, false));
                points.push({ x: L1, y: null });
                points.push(equation(L1, true));
                injected = true;

                if (Math.abs(x - L1) < 1e-9) continue;
            }

            var r = equation(x);
            points.push({ x: r.x, y: r.y });
        }

        return points;
    }

    _render(points) {
        var ctx    = document.getElementById(this.container).getContext('2d');
        var labels = {
            'deflection_plot'     : { label: 'Deflection',     unit: 'mm'   },
            'shear_force_plot'    : { label: 'Shear Force',    unit: 'kN'   },
            'bending_moment_plot' : { label: 'Bending Moment', unit: 'kN·m' }
        };
        var meta = labels[this.container] || { label: 'Value', unit: '' };

        if (this.chart) {
            this.chart.data.datasets[0].data = points;
            this.chart.update();
            return;
        }

        var existing = Chart.getChart(this.container);
        if (existing) existing.destroy();

        Chart.defaults.color       = '#7a7f9a';
        Chart.defaults.font.family = "'Courier New', monospace";
        Chart.defaults.font.size   = 11;

        this.chart = new Chart(ctx, {
            type: 'line',
            data: {
                datasets: [{
                    label       : meta.label,
                    data        : points,
                    borderColor : '#e63946',
                    borderWidth : 2,
                    pointRadius : 0,
                    tension     : 0.4,
                    spanGaps    : false,
                    fill        : {
                        target : 'origin',
                        above  : 'rgba(230,57,70,0.10)',
                        below  : 'rgba(230,57,70,0.10)'
                    }
                }]
            },
            options: {
                animation   : { duration: 500 },
                responsive  : true,
                interaction : { mode: 'index', intersect: false },
                plugins: {
                    legend  : { display: false },
                    tooltip : {
                        backgroundColor : '#1a1d27',
                        borderColor     : '#2e3248',
                        borderWidth     : 1,
                        callbacks       : {
                            label: function(ctx) {
                                if (ctx.parsed.y === null) return null;
                                return meta.label + ': ' + ctx.parsed.y.toFixed(3) + ' ' + meta.unit;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        type  : 'linear',
                        title : { display: true, text: 'Span (m)', color: '#7a7f9a' },
                        grid  : { color: '#1e2235' },
                        ticks : { color: '#7a7f9a' }
                    },
                    y: {
                        title : { display: true, text: meta.label + ' (' + meta.unit + ')', color: '#7a7f9a' },
                        grid  : { color: '#1e2235' },
                        ticks : { color: '#7a7f9a' }
                    }
                }
            }
        });
    }
}