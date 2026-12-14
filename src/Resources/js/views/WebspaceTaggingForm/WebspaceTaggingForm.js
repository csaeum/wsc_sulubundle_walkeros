// @flow
/*
 * This file is part of WSC Sulu WalkerOS Bundle.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */
import React from 'react';
import {observable, action, computed, toJS} from 'mobx';
import {observer} from 'mobx-react';
import {Form as FormComponent, Input, SingleSelect} from 'sulu-admin-bundle/components';
import Snackbar from 'sulu-admin-bundle/components/Snackbar';
import {withToolbar} from 'sulu-admin-bundle/containers';
import {Requester} from 'sulu-admin-bundle/services';
import {translate} from 'sulu-admin-bundle/utils';
import {adminConfig} from '../../adminConfig';

// The event groups (content, shop) come from the API (Configuration::EVENT_GROUPS)
const STATES = ['inherit', 'on', 'off'];

/**
 * View of the webspace tab "WalkerOS".
 *
 * Every switch has three states: inherit (default from the bundle configuration), on, off.
 * The endpoint comes from the admin config (WebspaceTaggingAdmin::getConfig).
 */
@observer
class WebspaceTaggingForm extends React.Component<*> {
    @observable groups: Object = {};
    @observable settings: Object = {enabled: 'inherit', events: {}, walkerUrl: '', ga4MeasurementId: '', metaPixelId: '', pinterestTagId: '', metaServer: 'inherit', pinterestServer: 'inherit'};
    @observable originalSettings: Object = {enabled: 'inherit', events: {}, walkerUrl: '', ga4MeasurementId: '', metaPixelId: '', pinterestTagId: '', metaServer: 'inherit', pinterestServer: 'inherit'};
    @observable loading: boolean = true;
    @observable saving: boolean = false;
    @observable error: ?string = null;

    constructor(props: *) {
        super(props);
        this.loadData();
    }

    componentDidUpdate(prevProps: *) {
        if (prevProps.router.attributes.webspace !== this.props.router.attributes.webspace) {
            this.loadData();
        }
    }

    get url(): string {
        return adminConfig.webspaceTaggingEndpoint
            + '?webspace=' + encodeURIComponent(this.props.router.attributes.webspace);
    }

    @computed get dirty(): boolean {
        return JSON.stringify(toJS(this.settings)) !== JSON.stringify(toJS(this.originalSettings));
    }

    @action loadData = () => {
        this.loading = true;
        this.error = null;

        if (!adminConfig.webspaceTaggingEndpoint) {
            this.error = translate('wsc.walkeros_routes_missing');
            this.loading = false;

            return;
        }

        Requester.get(this.url)
            .then(action((response) => {
                this.groups = response.groups || {};
                this.settings = {
                    enabled: response.settings.enabled,
                    events: {...response.settings.events},
                    walkerUrl: response.settings.walkerUrl || '',
                    ga4MeasurementId: response.settings.ga4MeasurementId || '',
                    metaPixelId: response.settings.metaPixelId || '',
                    pinterestTagId: response.settings.pinterestTagId || '',
                    metaServer: response.settings.metaServer || 'inherit',
                    pinterestServer: response.settings.pinterestServer || 'inherit',
                };
                this.originalSettings = JSON.parse(JSON.stringify(toJS(this.settings)));
                this.loading = false;
            }))
            .catch(action(() => {
                this.error = translate('wsc.walkeros_load_error');
                this.loading = false;
            }));
    };

    @action handleErrorClose = () => {
        this.error = null;
    };

    @action setEnabled = (value: string) => {
        this.settings.enabled = value;
    };

    @action setWalkerUrl = (value: ?string) => {
        this.settings.walkerUrl = value || '';
    };

    @action setGa4MeasurementId = (value: ?string) => {
        this.settings.ga4MeasurementId = value || '';
    };

    @action setMetaPixelId = (value: ?string) => {
        this.settings.metaPixelId = value || '';
    };

    @action setPinterestTagId = (value: ?string) => {
        this.settings.pinterestTagId = value || '';
    };

    @action setMetaServer = (value: string) => {
        this.settings.metaServer = value;
    };

    @action setPinterestServer = (value: string) => {
        this.settings.pinterestServer = value;
    };

    @action setEvent = (event: string, value: string) => {
        this.settings.events[event] = value;
    };

    @action handleSubmit = () => {
        this.saving = true;
        this.error = null;

        Requester.put(this.url, toJS(this.settings))
            .then(action((response) => {
                this.settings = {
                    enabled: response.settings.enabled,
                    events: {...response.settings.events},
                    walkerUrl: response.settings.walkerUrl || '',
                    ga4MeasurementId: response.settings.ga4MeasurementId || '',
                    metaPixelId: response.settings.metaPixelId || '',
                    pinterestTagId: response.settings.pinterestTagId || '',
                    metaServer: response.settings.metaServer || 'inherit',
                    pinterestServer: response.settings.pinterestServer || 'inherit',
                };
                this.originalSettings = JSON.parse(JSON.stringify(toJS(this.settings)));
                this.saving = false;
            }))
            .catch(action(() => {
                this.error = translate('wsc.walkeros_save_error');
                this.saving = false;
            }));
    };

    renderState(value: string, onChange: (value: string) => void) {
        return (
            <SingleSelect onChange={onChange} value={value}>
                {STATES.map((state) => (
                    <SingleSelect.Option key={state} value={state}>
                        {translate('wsc.walkeros_state_' + state)}
                    </SingleSelect.Option>
                ))}
            </SingleSelect>
        );
    }

    render() {
        if (this.loading) {
            return null;
        }

        const errorSnackbar = this.error && (
            <Snackbar message={this.error} onCloseClick={this.handleErrorClose} type="error" visible={true} />
        );

        if (!adminConfig.webspaceTaggingEndpoint) {
            return errorSnackbar;
        }

        return (
            <FormComponent>
                {errorSnackbar}
                <FormComponent.Section label={translate('wsc.walkeros_tagging')}>
                    <FormComponent.Field
                        colSpan={6}
                        description={translate('wsc.walkeros_tagging_info')}
                        label={translate('wsc.walkeros_enabled')}
                    >
                        {this.renderState(this.settings.enabled, this.setEnabled)}
                    </FormComponent.Field>
                    <FormComponent.Field
                        colSpan={12}
                        description={translate('wsc.walkeros_walker_url_info')}
                        label={translate('wsc.walkeros_walker_url')}
                    >
                        <Input onChange={this.setWalkerUrl} value={this.settings.walkerUrl} />
                    </FormComponent.Field>
                    <FormComponent.Field
                        colSpan={6}
                        description={translate('wsc.walkeros_ga4_info')}
                        label={translate('wsc.walkeros_ga4')}
                    >
                        <Input onChange={this.setGa4MeasurementId} value={this.settings.ga4MeasurementId} />
                    </FormComponent.Field>
                    <FormComponent.Field
                        colSpan={6}
                        description={translate('wsc.walkeros_meta_info')}
                        label={translate('wsc.walkeros_meta')}
                    >
                        <Input onChange={this.setMetaPixelId} value={this.settings.metaPixelId} />
                    </FormComponent.Field>
                    <FormComponent.Field
                        colSpan={6}
                        description={translate('wsc.walkeros_meta_server_info')}
                        label={translate('wsc.walkeros_meta_server')}
                    >
                        {this.renderState(this.settings.metaServer, this.setMetaServer)}
                    </FormComponent.Field>
                    <FormComponent.Field
                        colSpan={6}
                        description={translate('wsc.walkeros_pinterest_info')}
                        label={translate('wsc.walkeros_pinterest')}
                    >
                        <Input onChange={this.setPinterestTagId} value={this.settings.pinterestTagId} />
                    </FormComponent.Field>
                    <FormComponent.Field
                        colSpan={6}
                        description={translate('wsc.walkeros_pinterest_server_info')}
                        label={translate('wsc.walkeros_pinterest_server')}
                    >
                        {this.renderState(this.settings.pinterestServer, this.setPinterestServer)}
                    </FormComponent.Field>
                </FormComponent.Section>

                {Object.keys(this.groups).map((group) => (
                    <FormComponent.Section key={group} label={translate('wsc.walkeros_group_' + group)}>
                        {this.groups[group].map((event) => (
                            <FormComponent.Field
                                colSpan={6}
                                key={event}
                                label={translate('wsc.walkeros_event_' + event)}
                            >
                                {this.renderState(
                                    this.settings.events[event] || 'inherit',
                                    (value) => this.setEvent(event, value)
                                )}
                            </FormComponent.Field>
                        ))}
                    </FormComponent.Section>
                ))}
            </FormComponent>
        );
    }
}

WebspaceTaggingForm.getDerivedRouteAttributes = () => {
    return {};
};

const formWithToolbar = withToolbar(WebspaceTaggingForm, function() {
    return {
        items: [
            {
                disabled: !this.dirty || !adminConfig.webspaceTaggingEndpoint,
                icon: 'su-save',
                label: translate('sulu_admin.save'),
                loading: this.saving,
                onClick: this.handleSubmit,
                type: 'button',
            },
        ],
    };
});

export default formWithToolbar;
