import template from './stathubs-account.html.twig';
import './stathubs-account.scss';

const { Component } = Shopware;

Component.register('solu1-stathubs-account', {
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
            managedShop: false,
            email: '',
            password: '',
        };
    },

    created() {
        this.loadAccount();
    },

    methods: {
        loadAccount() {
            const httpClient = Shopware.Application.getContainer('init').httpClient;

            httpClient.get('/_action/solu1-stathubs/account', {
                headers: {
                    Authorization: `Bearer ${Shopware.Service('loginService').getToken()}`,
                    Accept: 'application/json',
                },
            }).then((response) => {
                const data = response.data || {};
                this.managedShop = data.managed === true;
                this.email = data.email || '';
                this.password = data.password || '';
            }).catch(() => {
                this.loadStoredAccount();
            });
        },

        loadStoredAccount() {
            Shopware.Service('systemConfigApiService')
                .getValues('solu1StatHubs.config')
                .then((values) => {
                    this.managedShop = values['solu1StatHubs.config.managedShop'] === true;
                    this.email = values['solu1StatHubs.config.accountEmail'] || '';
                    this.password = values['solu1StatHubs.config.accountPassword'] || '';
                });
        },
    },
});
