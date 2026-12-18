{% extends 'base.html.twig' %}
{% block body %}
    <h1>[[ project.title ]]</h1>
    <p>[[ project.description|default('Application Symfony + Twig générée par symInitializer.') ]]</p>
    {% if app.user %}
        <p class="welcome">Connecté en tant que <strong>{{ app.user.userIdentifier }}</strong>.</p>
    {% else %}
        <p><a class="button" href="{{ path('identity_login') }}">Se connecter</a></p>
    {% endif %}
    <p class="hint">Point de départ : ajoutez vos modules métier dans <code>src/</code> (voir <code>docs/technique.md</code>).</p>
{% endblock %}
