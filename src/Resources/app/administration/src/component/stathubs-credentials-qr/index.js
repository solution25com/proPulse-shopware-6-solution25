import template from './stathubs-credentials-qr.html.twig';
import './stathubs-credentials-qr.scss';
import qrcode from './qrcode-generator.js';

const { Component } = Shopware;

Component.register('solu1-stathubs-credentials-qr', {
    template,

    props: {
        value: {
            type: String,
            required: false,
            default: null,
        },
    },

    data() {
        return {
            qrSvg: '',
        };
    },

    created() {
        this.loadQr();
    },

    methods: {
        loadQr() {
            Shopware.Service('systemConfigApiService')
                .getValues('solu1StatHubs.config')
                .then((values) => {
                    const accessKey = values['solu1StatHubs.config.accessKey'] || '';
                    const secretKey = values['solu1StatHubs.config.secretKey'] || '';
                    const shopUrl = values['solu1StatHubs.config.shopUrl'] || '';

                    if (!accessKey || !secretKey || !shopUrl) {
                        this.qrSvg = '';
                        return;
                    }

                    // accessKey|secretKey|shopUrl|platformType — 0 is Shopware 6
                    const payload = [accessKey, secretKey, shopUrl, '0'].join('|');
                    const code = qrcode(0, 'M');
                    code.addData(payload);
                    code.make();
                    this.qrSvg = code.createSvgTag({ cellSize: 4, margin: 8 });
                });
        },
    },
});
