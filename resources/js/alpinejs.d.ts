declare module 'alpinejs' {
    interface Alpine {
        data<T extends object>(name: string, callback: () => T): Alpine;
        data<T extends object>(
            name: string,
            callback: (target: number) => T,
        ): Alpine;
        start(): void;
    }

    const Alpine: Alpine;

    export default Alpine;
}
