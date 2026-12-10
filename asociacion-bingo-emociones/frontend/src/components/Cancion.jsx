function Cancion({ cancion }) {
    return (
        <article className="cancion">
            <h3>{cancion.title}</h3>

            <p>
                {cancion.artist || 'Artista desconocido'}
            </p>
        </article>
    );
}

export default Cancion;
