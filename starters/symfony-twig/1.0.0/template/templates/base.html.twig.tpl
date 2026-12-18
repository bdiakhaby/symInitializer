<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{% block title %}[[ project.title ]]{% endblock %}</title>
        <link rel="stylesheet" href="{{ '/css/app.css' }}">
    </head>
    <body>
        <header class="topbar">
            <a class="brand" href="{{ path('home') }}">[[ project.title ]]</a>
            <nav>
                {% if app.user %}
                    <span>{{ app.user.userIdentifier }}</span>
                    <a href="{{ logout_path() }}">Déconnexion</a>
                {% else %}
                    <a href="{{ path('identity_login') }}">Connexion</a>
                {% endif %}
            </nav>
        </header>
        <main>
            {% for type, messages in app.flashes %}
                {% for message in messages %}<p class="flash flash-{{ type }}">{{ message }}</p>{% endfor %}
            {% endfor %}
            {% block body %}{% endblock %}
        </main>
    </body>
</html>
