define([
    "jquery",
    'Magento_Ui/js/modal/confirm',
    'Magento_Ui/js/modal/alert',
    "mage/translate",
    "prototype",
    "Magento_Catalog/catalog/product/composite/configure",
    'Magento_Ui/js/lib/view/utils/async'
], function (jQuery, confirm, alert, $t) {

    window.AdminOffer = new Class.create();

    AdminOffer.prototype = {
        initialize: function (data) {
            if (!data) {
                data = {};
            }
            this.loadBaseUrl = false;
            this.customerId = data.customer_id ? data.customer_id : false;
            this.storeId = data.store_id ? data.store_id : false;
            this.currencyId = false;
            this.currencySymbol = data.currency_symbol ? data.currency_symbol : '';
            this.addresses = data.addresses ? data.addresses : $H({});
            this.shippingAsBilling = data.shippingAsBilling ? data.shippingAsBilling : false;
            this.gridProducts = $H({});
            this.overlayData = $H({});
            this.giftMessageDataChanged = false;
            this.productConfigureAddFields = {};
            this.productPriceBase = {};
            this.summarizePrice = true;

            jQuery.async('#offer-items', (function () {
                this.dataArea = new QuoteFormArea('data', $(this.getAreaId('data')), this);
                this.itemsArea = Object.extend(new QuoteFormArea('items', $(this.getAreaId('items')), this), {
                    addControlButton: function (button) {
                        var controlButtonArea = $(this.node).select('.actions')[0];
                        var buttonLabel = button.label ? button.label : button._label;

                        if (typeof controlButtonArea != 'undefined') {
                            var buttons = controlButtonArea.childElements();
                            for (var i = 0; i < buttons.length; i++) {
                                if (buttons[i].innerHTML.include(buttonLabel)) {
                                    return;
                                }
                            }
                            button.insertIn(controlButtonArea, 'top');
                        }
                    }
                });

                var searchButtonId = 'add_products_to_quote';
                var searchButton = new ControlButton(jQuery.mage.__('Add Products'), searchButtonId);
                var searchAreaId = this.getAreaId('search');
                searchButton.onClick = function () {
                    $(searchAreaId).show();
                    var el = this;
                    window.setTimeout(function () {
                        el.remove();
                    }, 10);
                };

                if (jQuery('#' + this.getAreaId('items'))) {
                    this.dataArea.onLoad = this.dataArea.onLoad.wrap(function (proceed) {
                        proceed();
                        this._parent.itemsArea.setNode($(this._parent.getAreaId('items')));
                        this._parent.itemsArea.onLoad();
                    });

                    this.itemsArea.onLoad = this.itemsArea.onLoad.wrap(function (proceed) {
                        proceed();
                        if ($(searchAreaId) && !$(searchAreaId).visible() && !$(searchButtonId)) {
                            this.addControlButton(searchButton);
                        }
                    });
                    this.itemsArea.onLoad();
                }
            }).bind(this));
        },

        itemsLoaded: function () {
            jQuery('.action-add-tier').trigger('contentUpdated');
            jQuery('.action-delete-tier').trigger('contentUpdated');
        },

        dataLoaded: function () {
            console.log('Method: dataLoaded, Line: 106');
            this.dataShow();
        },

        setLoadBaseUrl: function (url) {
            this.loadBaseUrl = url;
        },

        productGridRowInit: function (grid, row) {
            var checkbox = $(row).select('.checkbox')[0];
            var inputs = $(row).select('.input-text');
            if (checkbox && inputs.length > 0) {
                checkbox.inputElements = inputs;
                for (var i = 0; i < inputs.length; i++) {
                    var input = inputs[i];
                    input.checkboxElement = checkbox;

                    var product = this.gridProducts.get(checkbox.value);
                    if (product) {
                        var defaultValue = product[input.name];
                        if (defaultValue) {
                            if (input.name == 'giftmessage') {
                                input.checked = true;
                            } else {
                                input.value = defaultValue;
                            }
                        }
                    }

                    input.disabled = !checkbox.checked || input.hasClassName('input-inactive');

                    Event.observe(input, 'keyup', this.productGridRowInputChange.bind(this));
                    Event.observe(input, 'change', this.productGridRowInputChange.bind(this));
                }
            }
        },

        productGridRowInputChange: function (event) {
            var element = Event.element(event);
            if (element && element.checkboxElement && element.checkboxElement.checked) {
                if (element.name != 'giftmessage' || element.checked) {
                    this.gridProducts.get(element.checkboxElement.value)[element.name] = element.value;
                } else if (
                    element.name == 'giftmessage'
                    &&
                    this.gridProducts.get(element.checkboxElement.value)[element.name]
                ) {
                    delete(this.gridProducts.get(element.checkboxElement.value)[element.name]);
                }
            }
        },

        productGridRowClick: function (grid, event) {
            var trElement = Event.findElement(event, 'tr');
            var qtyElement = trElement.select('input[name="qty"]')[0];
            var eventElement = Event.element(event);
            var isInputCheckbox = eventElement.tagName == 'INPUT' && eventElement.type == 'checkbox';
            var isInputQty = eventElement.tagName == 'INPUT' && eventElement.name == 'qty';
            if (trElement && !isInputQty) {
                var checkbox = Element.select(trElement, 'input[type="checkbox"]')[0];
                var confLink = Element.select(trElement, 'a')[0];
                var priceColl = Element.select(trElement, '.price')[0];
                if (checkbox) {
                    // processing non composite product
                    if (confLink.readAttribute('disabled')) {
                        var checked = isInputCheckbox ? checkbox.checked : !checkbox.checked;
                        grid.setCheckboxChecked(checkbox, checked);
                        // processing composite product
                    } else if (isInputCheckbox && !checkbox.checked) {
                        grid.setCheckboxChecked(checkbox, false);
                        // processing composite product
                    } else if (!isInputCheckbox || (isInputCheckbox && checkbox.checked)) {
                        var listType = confLink.readAttribute('list_type');
                        var productId = confLink.readAttribute('product_id');
                        if (typeof this.productPriceBase[productId] == 'undefined') {
                            var priceBase = priceColl.innerHTML.match(/.*?([\d,]+\.?\d*)/);
                            if (!priceBase) {
                                this.productPriceBase[productId] = 0;
                            } else {
                                this.productPriceBase[productId] = parseFloat(priceBase[1].replace(/,/g, ''));
                            }
                        }
                        productConfigure.setConfirmCallback(listType, function () {
                            // sync qty of popup and qty of grid
                            var confirmedCurrentQty = productConfigure.getCurrentConfirmedQtyElement();
                            if (qtyElement && confirmedCurrentQty && !isNaN(confirmedCurrentQty.value)) {
                                qtyElement.value = confirmedCurrentQty.value;
                            }
                            // calc and set product price
                            var productPrice = this._calcProductPrice();
                            if (this._isSummarizePrice()) {
                                productPrice += this.productPriceBase[productId];
                            }
                            productPrice = parseFloat(productPrice);
                            priceColl.innerHTML = this.currencySymbol + productPrice.toFixed(2);
                            // and set checkbox checked
                            grid.setCheckboxChecked(checkbox, true);
                        }.bind(this));
                        productConfigure.setCancelCallback(listType, function () {
                            if (
                                !$(productConfigure.confirmedCurrentId)
                                ||
                                !$(productConfigure.confirmedCurrentId).innerHTML
                            ) {
                                grid.setCheckboxChecked(checkbox, false);
                            }
                        });
                        productConfigure.setShowWindowCallback(listType, function () {
                            // sync qty of grid and qty of popup
                            var formCurrentQty = productConfigure.getCurrentFormQtyElement();
                            if (formCurrentQty && qtyElement && !isNaN(qtyElement.value)) {
                                formCurrentQty.value = qtyElement.value;
                            }
                        }.bind(this));
                        productConfigure.showItemConfiguration(listType, productId);
                    }
                }
            }
        },

        /**
         * Is need to summarize price
         */
        _isSummarizePrice: function (elm) {
            if (elm && elm.hasAttribute('summarizePrice')) {
                this.summarizePrice = parseInt(elm.readAttribute('summarizePrice'));
            }
            return this.summarizePrice;
        },
        /**
         * Calc product price through its options
         */
        _calcProductPrice: function () {
            var productPrice = 0;
            var getPriceFields = function (elms) {
                var productPrice = 0;
                var getPrice = function (elm) {
                    var optQty = 1;
                    if (elm.hasAttribute('qtyId')) {
                        if (!$(elm.getAttribute('qtyId')).value) {
                            return 0;
                        } else {
                            optQty = parseFloat($(elm.getAttribute('qtyId')).value);
                        }
                    }
                    if (elm.hasAttribute('price') && !elm.disabled) {
                        return parseFloat(elm.readAttribute('price')) * optQty;
                    }
                    return 0;
                };
                for (var i = 0; i < elms.length; i++) {
                    if (elms[i].type == 'select-one' || elms[i].type == 'select-multiple') {
                        for (var ii = 0; ii < elms[i].options.length; ii++) {
                            if (elms[i].options[ii].selected) {
                                if (this._isSummarizePrice(elms[i].options[ii])) {
                                    productPrice += getPrice(elms[i].options[ii]);
                                } else {
                                    productPrice = getPrice(elms[i].options[ii]);
                                }
                            }
                        }
                    } else if ((
                        (elms[i].type == 'checkbox' || elms[i].type == 'radio'
                        ) && elms[i].checked
                    ) || (
                        (elms[i].type == 'file'
                            || elms[i].type == 'text'
                            || elms[i].type == 'textarea'
                            || elms[i].type == 'hidden'
                        ) && Form.Element.getValue(elms[i])
                    )) {
                        if (this._isSummarizePrice(elms[i])) {
                            productPrice += getPrice(elms[i]);
                        } else {
                            productPrice = getPrice(elms[i]);
                        }
                    }
                }
                return productPrice;
            }.bind(this);
            productPrice += getPriceFields($(productConfigure.confirmedCurrentId).getElementsByTagName('input'));
            productPrice += getPriceFields($(productConfigure.confirmedCurrentId).getElementsByTagName('select'));
            productPrice += getPriceFields($(productConfigure.confirmedCurrentId).getElementsByTagName('textarea'));
            return productPrice;
        },

        productGridCheckboxCheck: function (grid, element, checked) {
            if (checked) {
                if (element.inputElements) {
                    this.gridProducts.set(element.value, {});
                    var product = this.gridProducts.get(element.value);
                    for (var i = 0; i < element.inputElements.length; i++) {
                        var input = element.inputElements[i];
                        if (!input.hasClassName('input-inactive')) {
                            input.disabled = false;
                            if (input.name == 'qty' && !input.value) {
                                input.value = 1;
                            }
                        }

                        if (input.checked || input.name != 'giftmessage') {
                            product[input.name] = input.value;
                        } else if (product[input.name]) {
                            delete(product[input.name]);
                        }
                    }
                }
            } else {
                if (element.inputElements) {
                    for (var i = 0; i < element.inputElements.length; i++) {
                        element.inputElements[i].disabled = true;
                    }
                }
                this.gridProducts.unset(element.value);
            }
            grid.reloadParams = {'products[]': this.gridProducts.keys()};
        },

        /**
         * Submit configured products to quote
         */
        productGridAddSelected: function () {
            if (this.productGridShowButton) {
                Element.show(this.productGridShowButton);
            }
            let area = [
                'search',
                'items',
                'shipping_method',
                'totals',
                'convert',
                'giftmessage',
                'billing_method',
                'offer_tab_summary',
            ];
            // prepare additional fields and filtered items of products
            var fieldsPrepare = {};
            var itemsFilter = [];
            var products = this.gridProducts.toObject();
            for (var productId in products) {
                itemsFilter.push(productId);
                var paramKey = 'item[' + productId + ']';
                for (var productParamKey in products[productId]) {
                    paramKey += '[' + productParamKey + ']';
                    fieldsPrepare[paramKey] = products[productId][productParamKey];
                }
            }
            this.productConfigureSubmit('product_to_add', area, fieldsPrepare, itemsFilter);
            productConfigure.clean('quote_items');
            this.hideArea('search');
            this.gridProducts = $H({});
        },

        /**
         * Close product search grid on quotation view page
         */
        closeProductSearchGrid: function () {
            this.hideArea('search');
            this.loadArea(['items', 'shipping_method', 'billing_method', 'totals', 'convert', 'giftmessage','offer_tab_summary'], true);
        },

        dataShow: function () {
            console.log('Method: dataShow, Line: ');
            if ($('submit_quote_top_button')) {
                $('submit_quote_top_button').show();
            }
            this.showArea('data');
        },

        itemsUpdate: function () {
            let area = [
                'sidebar',
                'items',
                'shipping_method',
                'billing_method',
                'totals',
                'convert',
                'giftmessage',
                'offer_tab_summary',
            ];

            // prepare additional fields
            var fieldsPrepare = {update_items: 1};
            var info = $('offer-items_grid').select('input', 'select', 'textarea');
            for (var i = 0; i < info.length; i++) {
                if (!info[i].disabled
                    && (info[i].type != 'checkbox' || info[i].checked)
                    && (info[i].type != 'radio' || info[i].checked)
                ) {
                    if (info[i].type == 'select-one') {
                        var select = info[i];
                        var selectedOption = select.options[select.selectedIndex];
                        if (selectedOption.dataset.action == 'move-to-section') {
                            fieldsPrepare[selectedOption.dataset.name] = selectedOption.value;
                        }
                    }

                    fieldsPrepare[info[i].name] = info[i].getValue();
                    if (info[i].getValue() == 'remove') {
                        fieldsPrepare['remove_items'] = 1;
                    }
                    if (info[i].getValue() == 'duplicate') {
                        fieldsPrepare['duplicate_items'] = 1;
                    }
                }
            }
            fieldsPrepare = Object.extend(fieldsPrepare, this.productConfigureAddFields);
            this.productConfigureSubmit('quote_items', area, fieldsPrepare);
            this.quoteItemChanged = false;
        },

        /**
         * Submit batch of configured products
         *
         * @param listType
         * @param area
         * @param fieldsPrepare
         * @param itemsFilter
         */
        productConfigureSubmit: function (listType, area, fieldsPrepare, itemsFilter) {
            // prepare loading areas and build url
            area = this.prepareArea(area);
            this.loadingAreas = area;
            var url = this.loadBaseUrl + 'block/' + area + '?isAjax=true';

            // prepare additional fields
            fieldsPrepare = this.prepareParams(fieldsPrepare);
            fieldsPrepare.reset_shipping = 0;
            fieldsPrepare.json = 1;

            // create fields
            var fields = [];
            for (var name in fieldsPrepare) {
                fields.push(new Element('input', {type: 'hidden', name: name, value: fieldsPrepare[name]}));
            }
            productConfigure.addFields(fields);

            // filter items
            if (itemsFilter) {
                productConfigure.addItemsFilter(listType, itemsFilter);
            }

            // prepare and do submit
            productConfigure.addListType(listType, {urlSubmit: url});
            productConfigure.setOnLoadIFrameCallback(listType, function (response) {
                this.loadAreaResponseHandler(response);
            }.bind(this));
            productConfigure.submit(listType);

            // clean
            this.productConfigureAddFields = {};
        },

        /**
         * Show configuration of quote item
         *
         * @param itemId
         */
        showQuoteItemConfiguration: function (itemId) {
            var listType = 'offer_items';
            var qtyElement = $('offer-items_grid').select('input[name="item\[' + itemId + '\]\[qty\]"]')[0];
            productConfigure.setConfirmCallback(listType, function () {
                // sync qty of popup and qty of grid
                var confirmedCurrentQty = productConfigure.getCurrentConfirmedQtyElement();
                if (qtyElement && confirmedCurrentQty && !isNaN(confirmedCurrentQty.value)) {
                    qtyElement.value = confirmedCurrentQty.value;
                }
                this.productConfigureAddFields['item[' + itemId + '][configured]'] = 1;
                this.itemsUpdate();

            }.bind(this));
            productConfigure.setShowWindowCallback(listType, function () {
                // sync qty of grid and qty of popup
                var formCurrentQty = productConfigure.getCurrentFormQtyElement();
                if (formCurrentQty && qtyElement && !isNaN(qtyElement.value)) {
                    formCurrentQty.value = qtyElement.value;
                }
            }.bind(this));
            productConfigure.showItemConfiguration(listType, itemId);
        },

        loadArea: function (area, indicator, params) {
            var deferred = new jQuery.Deferred();
            var url = this.loadBaseUrl;
            if (area) {
                area = this.prepareArea(area);
                url += 'block/' + area;
            }

            if (indicator === true) {
                indicator = 'html-body';
            }

            params = this.prepareParams(params);
            params.json = true;

            if (!this.loadingAreas) {
                this.loadingAreas = [];
            }

            if (indicator) {
                this.loadingAreas = area;
                new Ajax.Request(url, {
                    parameters: params,
                    loaderArea: indicator,
                    onSuccess: function (transport) {
                        var response = transport.responseText.evalJSON();
                        this.loadAreaResponseHandler(response);
                        deferred.resolve();
                    }.bind(this)
                });
            } else {
                new Ajax.Request(url, {
                    parameters: params,
                    loaderArea: indicator,
                    onSuccess: function (transport) {
                        deferred.resolve();
                    }
                });
            }
            if (typeof productConfigure != 'undefined' && area instanceof Array && area.indexOf('items') != -1) {
                productConfigure.clean('quote_items');
            }
            return deferred.promise();
        },

        loadAreaResponseHandler: function (response) {
            if (response.reload) {
                location.reload();
            }
            if (response.error) {
                alert({
                    content: response.message
                });
            }
            if (response.ajaxExpired && response.ajaxRedirect) {
                setLocation(response.ajaxRedirect);
            }
            if (!this.loadingAreas) {
                this.loadingAreas = [];
            }
            if (typeof this.loadingAreas == 'string') {
                this.loadingAreas = [this.loadingAreas];
            }
            if (this.loadingAreas.indexOf('message') == -1) {
                this.loadingAreas.push('message');
            }
            if (response.header) {
                jQuery('.page-actions-inner').attr('data-title', response.header);
            }

            for (var i = 0; i < this.loadingAreas.length; i++) {
                var id = this.loadingAreas[i];
                if ($(this.getAreaId(id))) {
                    if ('message' != id || response[id]) {
                        $(this.getAreaId(id)).update(response[id]);
                    }
                    if ($(this.getAreaId(id)).callback) {
                        this[$(this.getAreaId(id)).callback]();
                    }
                }
            }
        },

        prepareArea: function (area) {
            if (this.giftMessageDataChanged) {
                return area.without('giftmessage');
            }
            return area;
        },

        hideArea: function (area) {
            var id = this.getAreaId(area);
            if ($(id)) {
                $(id).hide();
                this.areaOverlay();
            }
        },

        areaOverlay: function () {
            $H(offer.overlayData).each(function (e) {
                e.value.fx();
            });
        },

        getAreaId: function (area) {
            return 'offer-' + area;
        },

        prepareParams: function (params) {
            if (!params) {
                params = {};
            }
            if (!params.customer_id) {
                params.customer_id = this.customerId;
            }
            if (!params.store_id) {
                params.store_id = this.storeId;
            }
            if (!params.currency_id) {
                params.currency_id = this.currencyId;
            }
            if (!params.form_key) {
                params.form_key = FORM_KEY;
            }

            return params;
        },
    };

    window.QuoteFormArea = Class.create();
    QuoteFormArea.prototype = {
        _name: null,
        _node: null,
        _parent: null,
        _callbackName: null,

        initialize: function (name, node, parent) {
            if (!node) {
                return;
            }

            this._name = name;
            this._parent = parent;
            this._callbackName = node.callback;
            if (typeof this._callbackName == 'undefined') {
                this._callbackName = name + 'Loaded';
                node.callback = this._callbackName;
            }
            parent[this._callbackName] = parent[this._callbackName].wrap((function (proceed) {
                proceed();
                this.onLoad();
            }).bind(this));

            this.setNode(node);
        },

        setNode: function (node) {
            if (!node.callback) {
                node.callback = this._callbackName;
            }
            this.node = node;
        },

        onLoad: function () {
        }
    };

    window.ControlButton = Class.create();

    ControlButton.prototype = {
        _label: '',
        _node: null,

        initialize: function (label, id) {
            this._label = label;
            this._node = new Element('button', {
                'class': 'action-secondary action-add',
                'type': 'button'
            });
            if (typeof id !== 'undefined') {
                this._node.setAttribute('id', id)
            }
        },

        onClick: function () {
        },

        insertIn: function (element, position) {
            var node = Object.extend(this._node),
                content = {};
            node.observe('click', this.onClick);
            node.update('<span>' + this._label + '</span>');
            content[position] = node;
            Element.insert(element, content);
        }
    };

});
