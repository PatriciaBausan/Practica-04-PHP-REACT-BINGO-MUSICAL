import { useState } from 'react';
import { postJson } from '../lib/api.js';
import { EMOCIONES, TEMAS } from '../lib/emociones.js';

export default function SelectorEmocion() {
    const [emotion, setEmotion] = useState('calma');
    const [temas, setTemas] = useState([]);
    const [mensaje, setMensaje] = useState('');

    function alternarTema(slug) {
        setTemas(actuales => actuales.includes(slug)
            ? actuales.filter(t => t !== slug)
            : [...actuales, slug]
        );
    }

    async function enviar(evento) {
        evento.preventDefault();

        try {
            const datos = await postJson(
                '/api/disponibilidad.php',
                { emotion, themes: temas }
            );

            setMensaje(`PHP acepta «${datos.emotion}»`);
        } catch (e) {
            setMensaje(`Error ${e.status}: ${e.message}`);
        }
    }

    return (
        <form className="tarjeta" onSubmit={enviar}>
            <h2>Elige tu emoción</h2>

            <label htmlFor="emotion">Emoción</label>

            <select
                id="emotion"
                value={emotion}
                onChange={e => setEmotion(e.target.value)}
            >
                {EMOCIONES.map(e => (
                    <option key={e.slug} value={e.slug}>
                        {e.nombre}
                    </option>
                ))}

                <option value="feliz">
                    Feliz (provoca un 422)
                </option>
            </select>

            <fieldset>
                <legend>Temas musicales</legend>

                {TEMAS.map(t => (
                    <label key={t.slug} className="chip">
                        <input
                            type="checkbox"
                            checked={temas.includes(t.slug)}
                            onChange={() => alternarTema(t.slug)}
                        />

                        {t.nombre}
                    </label>
                ))}
            </fieldset>

            <button type="submit">
                Comprobar con PHP
            </button>

            {mensaje && (
                <p role="status">{mensaje}</p>
            )}
        </form>
    );
}
